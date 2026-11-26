import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/l10n/app_strings.dart';
import '../../core/theme/app_tokens.dart';
import '../../core/utils/installment_math.dart';
import '../../core/widgets/arch_network_image.dart';
import '../../core/widgets/brand_mark.dart';
import '../../core/widgets/installment_calculator_card.dart';
import '../../core/widgets/listing_card.dart';
import '../../data/models/bootstrap_models.dart';
import '../../data/models/listing_models.dart';
import '../../state/app_providers.dart';

class HomeScreen extends ConsumerStatefulWidget {
  const HomeScreen({super.key});

  @override
  ConsumerState<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends ConsumerState<HomeScreen> {
  final _searchCtrl = TextEditingController();
  String _selectedTab = 'all';

  late Future<List<ListingSummary>> _showcaseFuture;

  @override
  void initState() {
    super.initState();
    _showcaseFuture = _loadShowcase(_selectedTab);
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<List<ListingSummary>> _loadShowcase(String tab) async {
    final repo = ref.read(publicRepositoryProvider);
    final res = await repo.fetchListings(
      section: tab == 'all' ? null : tab,
      perPage: 6,
    );
    return res.items;
  }

  void _selectTab(String tab) {
    setState(() {
      _selectedTab = tab;
      _showcaseFuture = _loadShowcase(tab);
    });
  }

  void _submitSearch() {
    final q = _searchCtrl.text.trim();
    ref.read(catalogFilterProvider.notifier).update(
          CatalogFilterState(
            section: _selectedTab == 'all' ? 'sale' : _selectedTab,
            q: q,
          ),
        );
    context.go('/catalog');
  }

  @override
  Widget build(BuildContext context) {
    final bootstrapAsync = ref.watch(bootstrapProvider);
    final saved = ref.watch(savedListingsProvider);

    return RefreshIndicator(
      color: AppTokens.emerald,
      onRefresh: () async {
        ref.invalidate(bootstrapProvider);
        setState(() {
          _showcaseFuture = _loadShowcase(_selectedTab);
        });
        await _showcaseFuture;
      },
      child: ListView(
        padding: EdgeInsets.zero,
        children: [
          // 1. Obsidian Enterprise Hero + Command Search
          Container(
            color: AppTokens.obsidian,
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 22),
            child: SafeArea(
              bottom: false,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      const BrandMark(size: 38),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              AppStrings.appTitle,
                              style: Theme.of(context)
                                  .textTheme
                                  .titleSmall
                                  ?.copyWith(
                                    color: Colors.white,
                                    fontWeight: FontWeight.w700,
                                  ),
                            ),
                            Text(
                              AppStrings.appSubtitle,
                              style: Theme.of(context)
                                  .textTheme
                                  .bodySmall
                                  ?.copyWith(color: Colors.white60),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 20),
                  Text(
                    AppStrings.heroEyebrow,
                    style: Theme.of(context).textTheme.labelMedium?.copyWith(
                          color: AppTokens.brass,
                          fontWeight: FontWeight.w600,
                        ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    AppStrings.heroTitle,
                    style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                          color: Colors.white,
                          fontWeight: FontWeight.w700,
                          height: 1.35,
                        ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    AppStrings.heroSubtitle,
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                          color: Colors.white70,
                          height: 1.5,
                        ),
                  ),
                  const SizedBox(height: 16),

                  // Search Bar
                  Container(
                    decoration: BoxDecoration(
                      color: AppTokens.surface,
                      borderRadius: BorderRadius.circular(14),
                    ),
                    padding: const EdgeInsets.all(6),
                    child: Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _searchCtrl,
                            textInputAction: TextInputAction.search,
                            onSubmitted: (_) => _submitSearch(),
                            decoration: const InputDecoration(
                              hintText: AppStrings.searchPlaceholder,
                              prefixIcon: Icon(Icons.search_rounded),
                              border: InputBorder.none,
                              enabledBorder: InputBorder.none,
                              focusedBorder: InputBorder.none,
                              filled: false,
                              contentPadding: EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 12,
                              ),
                            ),
                          ),
                        ),
                        FilledButton(
                          onPressed: _submitSearch,
                          child: const Text(AppStrings.searchButton),
                        ),
                      ],
                    ),
                  ),

                  // Live DB Stats Strip
                  bootstrapAsync.when(
                    data: (data) => Padding(
                      padding: const EdgeInsets.only(top: 16),
                      child: Row(
                        children: [
                          Expanded(
                            child: _StatTile(
                              value: '${data.stats.publishedListingsCount}',
                              label: AppStrings.statsPublished,
                            ),
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: _StatTile(
                              value: '${data.stats.installmentListingsCount}',
                              label: AppStrings.statsInstallments,
                            ),
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: _StatTile(
                              value: '${data.stats.districtsCount}',
                              label: AppStrings.statsDistricts,
                            ),
                          ),
                        ],
                      ),
                    ),
                    loading: () => const SizedBox(height: 16),
                    error: (e, st) => const SizedBox(height: 16),
                  ),
                ],
              ),
            ),
          ),

          // 2. Beni Suef Neighborhood Spotlight Bento Rail
          bootstrapAsync.when(
            data: (data) => _DistrictSpotlightSection(
              districts: data.spotlightDistricts,
              onSelectDistrict: (district) {
                ref.read(catalogFilterProvider.notifier).update(
                      CatalogFilterState(
                        section: 'sale',
                        locationId: district.id,
                      ),
                    );
                context.go('/catalog');
              },
            ),
            loading: () => const Padding(
              padding: EdgeInsets.all(24),
              child: Center(
                child: CircularProgressIndicator(color: AppTokens.emerald),
              ),
            ),
            error: (err, _) => Padding(
              padding: const EdgeInsets.all(16),
              child: Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    children: [
                      Text(err.toString()),
                      const SizedBox(height: 10),
                      OutlinedButton(
                        onPressed: () => ref.invalidate(bootstrapProvider),
                        child: const Text(AppStrings.retry),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),

          // 3. Tabbed Inventory Showcase
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  AppStrings.latestShowcaseTitle,
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(
                        fontWeight: FontWeight.w700,
                      ),
                ),
                TextButton(
                  onPressed: () {
                    ref.read(catalogFilterProvider.notifier).update(
                          CatalogFilterState(
                            section: _selectedTab == 'all' ? 'sale' : _selectedTab,
                          ),
                        );
                    context.go('/catalog');
                  },
                  child: const Text(AppStrings.viewAll),
                ),
              ],
            ),
          ),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Row(
              children: [
                _FilterChipTab(
                  label: AppStrings.tabAll,
                  selected: _selectedTab == 'all',
                  onTap: () => _selectTab('all'),
                ),
                const SizedBox(width: 8),
                _FilterChipTab(
                  label: AppStrings.tabSale,
                  selected: _selectedTab == 'sale',
                  onTap: () => _selectTab('sale'),
                ),
                const SizedBox(width: 8),
                _FilterChipTab(
                  label: AppStrings.tabInstallment,
                  selected: _selectedTab == 'installment',
                  onTap: () => _selectTab('installment'),
                ),
                const SizedBox(width: 8),
                _FilterChipTab(
                  label: AppStrings.tabRent,
                  selected: _selectedTab == 'rent',
                  onTap: () => _selectTab('rent'),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),

          FutureBuilder<List<ListingSummary>>(
            future: _showcaseFuture,
            builder: (context, snapshot) {
              if (snapshot.connectionState == ConnectionState.waiting) {
                return const Padding(
                  padding: EdgeInsets.all(28),
                  child: Center(
                    child: CircularProgressIndicator(color: AppTokens.emerald),
                  ),
                );
              }
              if (snapshot.hasError) {
                return Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  child: Card(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        children: [
                          Text(snapshot.error.toString()),
                          const SizedBox(height: 8),
                          OutlinedButton(
                            onPressed: () => _selectTab(_selectedTab),
                            child: const Text(AppStrings.retry),
                          ),
                        ],
                      ),
                    ),
                  ),
                );
              }
              final items = snapshot.data ?? const [];
              if (items.isEmpty) {
                return const Padding(
                  padding: EdgeInsets.all(20),
                  child: Center(child: Text(AppStrings.catalogEmptyTitle)),
                );
              }

              return Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16),
                child: Column(
                  children: items
                      .map(
                        (item) => Padding(
                          padding: const EdgeInsets.only(bottom: 14),
                          child: ListingCard(
                            listing: item,
                            isFavorite: saved.isFavorite(item.property.code),
                            isCompared: saved.isCompared(item.property.code),
                            onTap: () => context.push(
                              '/listings/${item.property.code}?offer_type=${item.offerType}',
                            ),
                            onToggleFavorite: () => ref
                                .read(savedListingsProvider.notifier)
                                .toggleFavorite(item.property.code),
                            onToggleCompare: () {
                              final added = ref
                                  .read(savedListingsProvider.notifier)
                                  .toggleCompare(item.property.code);
                              if (!added && context.mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  const SnackBar(
                                    content: Text(AppStrings.compareMaxHint),
                                  ),
                                );
                              }
                            },
                          ),
                        ),
                      )
                      .toList(),
                ),
              );
            },
          ),

          // 4. Interactive Installment Simulator
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
            child: InstallmentCalculatorCard(
              onBrowseMatching: () {
                ref.read(catalogFilterProvider.notifier).update(
                      const CatalogFilterState(section: 'installment'),
                    );
                context.go('/catalog');
              },
            ),
          ),

          // 5. Owner Portal Strip
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 28),
            child: Container(
              decoration: BoxDecoration(
                color: AppTokens.emerald,
                borderRadius: BorderRadius.circular(AppTokens.radiusCard),
              ),
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    AppStrings.ownerBannerTitle,
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                          color: Colors.white,
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    AppStrings.ownerBannerBody,
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                          color: Colors.white70,
                        ),
                  ),
                  const SizedBox(height: 14),
                  FilledButton(
                    onPressed: () => context.go('/owners'),
                    style: FilledButton.styleFrom(
                      backgroundColor: Colors.white,
                      foregroundColor: AppTokens.obsidian,
                    ),
                    child: const Text(AppStrings.ownerBannerCta),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _StatTile extends StatelessWidget {
  const _StatTile({required this.value, required this.label});

  final String value;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
      decoration: BoxDecoration(
        color: AppTokens.slate,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.white12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            value,
            style: AppTokens.monoStyle(
              fontSize: 18,
              fontWeight: FontWeight.w600,
              color: AppTokens.brass,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: Theme.of(context).textTheme.bodySmall?.copyWith(
                  color: Colors.white70,
                  fontSize: 11,
                ),
          ),
        ],
      ),
    );
  }
}

class _DistrictSpotlightSection extends StatelessWidget {
  const _DistrictSpotlightSection({
    required this.districts,
    required this.onSelectDistrict,
  });

  final List<SpotlightDistrict> districts;
  final ValueChanged<SpotlightDistrict> onSelectDistrict;

  @override
  Widget build(BuildContext context) {
    if (districts.isEmpty) {
      return const SizedBox.shrink();
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 20, 16, 10),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                AppStrings.districtsEyebrow,
                style: Theme.of(context).textTheme.labelMedium?.copyWith(
                      color: AppTokens.brassDark,
                      fontWeight: FontWeight.w600,
                    ),
              ),
              const SizedBox(height: 2),
              Text(
                AppStrings.districtsTitle,
                style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
              ),
            ],
          ),
        ),
        SizedBox(
          height: 175,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            itemCount: districts.length,
            separatorBuilder: (context, index) => const SizedBox(width: 12),
            itemBuilder: (context, index) {
              final d = districts[index];
              return SizedBox(
                width: 220,
                child: Card(
                  clipBehavior: Clip.antiAlias,
                  child: InkWell(
                    onTap: () => onSelectDistrict(d),
                    child: Stack(
                      fit: StackFit.expand,
                      children: [
                        ArchNetworkImage(url: d.imageUrl, fallbackLabel: d.nameAr),
                        Container(
                          decoration: BoxDecoration(
                            gradient: LinearGradient(
                              begin: Alignment.topCenter,
                              end: Alignment.bottomCenter,
                              colors: [
                                Colors.transparent,
                                AppTokens.obsidian.withValues(alpha: 0.88),
                              ],
                            ),
                          ),
                        ),
                        Positioned(
                          right: 12,
                          left: 12,
                          bottom: 12,
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                d.nameAr,
                                style: Theme.of(context)
                                    .textTheme
                                    .titleSmall
                                    ?.copyWith(
                                      color: Colors.white,
                                      fontWeight: FontWeight.w700,
                                    ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                '${d.count} ${AppStrings.districtsUnits}'
                                '${d.minPrice != null ? ' • ${AppStrings.districtsStartingFrom} ${formatEgpString(d.minPrice)} ${AppStrings.egp}' : ''}',
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: Theme.of(context)
                                    .textTheme
                                    .bodySmall
                                    ?.copyWith(
                                      color: Colors.white70,
                                      fontSize: 11,
                                    ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }
}

class _FilterChipTab extends StatelessWidget {
  const _FilterChipTab({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return ChoiceChip(
      label: Text(label),
      selected: selected,
      onSelected: (_) => onTap(),
      selectedColor: AppTokens.emerald,
      backgroundColor: AppTokens.surface,
      labelStyle: TextStyle(
        color: selected ? Colors.white : AppTokens.obsidian,
        fontWeight: FontWeight.w600,
      ),
      side: BorderSide(
        color: selected ? AppTokens.emerald : AppTokens.hairline,
      ),
    );
  }
}
