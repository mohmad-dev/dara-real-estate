import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/l10n/app_strings.dart';
import '../../core/theme/app_tokens.dart';
import '../../core/widgets/listing_card.dart';
import '../../data/models/bootstrap_models.dart';
import '../../data/models/listing_models.dart';
import '../../state/app_providers.dart';

class CatalogScreen extends ConsumerStatefulWidget {
  const CatalogScreen({super.key});

  @override
  ConsumerState<CatalogScreen> createState() => _CatalogScreenState();
}

class _CatalogScreenState extends ConsumerState<CatalogScreen> {
  final _searchCtrl = TextEditingController();
  final List<ListingSummary> _items = [];
  int _currentPage = 1;
  bool _hasMore = false;
  bool _loading = true;
  bool _loadingMore = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _searchCtrl.text = ref.read(catalogFilterProvider).q;
      _fetch(reset: true);
    });
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _fetch({required bool reset}) async {
    final filter = ref.read(catalogFilterProvider);
    final nextPage = reset ? 1 : _currentPage + 1;

    setState(() {
      _error = null;
      if (reset) {
        _loading = true;
      } else {
        _loadingMore = true;
      }
    });

    try {
      final res = await ref.read(publicRepositoryProvider).fetchListings(
            section: filter.section,
            q: filter.q,
            locationId: filter.locationId,
            category: filter.category,
            finishingStatus: filter.finishingStatus,
            minPrice: filter.minPrice,
            maxPrice: filter.maxPrice,
            minArea: filter.minArea,
            maxArea: filter.maxArea,
            sort: filter.sort,
            page: nextPage,
          );
      if (!mounted) return;
      setState(() {
        if (reset) {
          _items
            ..clear()
            ..addAll(res.items);
        } else {
          _items.addAll(res.items);
        }
        _currentPage = res.currentPage;
        _hasMore = res.hasMore;
        _loading = false;
        _loadingMore = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString();
        _loading = false;
        _loadingMore = false;
      });
    }
  }

  Future<void> _openFilterSheet(BootstrapData? bootstrap) async {
    final current = ref.read(catalogFilterProvider);
    int? locationId = current.locationId;
    String? category = current.category;
    String? finishing = current.finishingStatus;
    String sort = current.sort;
    final minPriceCtrl = TextEditingController(text: current.minPrice);
    final maxPriceCtrl = TextEditingController(text: current.maxPrice);
    final minAreaCtrl = TextEditingController(text: current.minArea);
    final maxAreaCtrl = TextEditingController(text: current.maxArea);

    final applied = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppTokens.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx, setSheetState) {
            return Padding(
              padding: EdgeInsets.fromLTRB(
                16,
                16,
                16,
                MediaQuery.of(ctx).viewInsets.bottom + 16,
              ),
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text(
                      AppStrings.filterSheetTitle,
                      style: Theme.of(ctx).textTheme.titleMedium?.copyWith(
                            fontWeight: FontWeight.w700,
                          ),
                    ),
                    const SizedBox(height: 14),
                    DropdownButtonFormField<int?>(
                      initialValue: locationId,
                      decoration: const InputDecoration(
                        labelText: AppStrings.filterLocation,
                      ),
                      items: [
                        const DropdownMenuItem<int?>(
                          value: null,
                          child: Text(AppStrings.filterAllLocations),
                        ),
                        ...?bootstrap?.locations.map(
                          (loc) => DropdownMenuItem<int?>(
                            value: loc.id,
                            child: Text(loc.nameAr),
                          ),
                        ),
                      ],
                      onChanged: (v) => setSheetState(() => locationId = v),
                    ),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<String?>(
                      initialValue: category,
                      decoration: const InputDecoration(
                        labelText: AppStrings.filterCategory,
                      ),
                      items: [
                        const DropdownMenuItem<String?>(
                          value: null,
                          child: Text(AppStrings.filterAllCategories),
                        ),
                        ...?bootstrap?.options.categories.entries.map(
                          (e) => DropdownMenuItem<String?>(
                            value: e.key,
                            child: Text(e.value),
                          ),
                        ),
                      ],
                      onChanged: (v) => setSheetState(() => category = v),
                    ),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<String?>(
                      initialValue: finishing,
                      decoration: const InputDecoration(
                        labelText: AppStrings.filterFinishing,
                      ),
                      items: [
                        const DropdownMenuItem<String?>(
                          value: null,
                          child: Text(AppStrings.filterAllFinishing),
                        ),
                        ...?bootstrap?.options.finishingStatuses.entries.map(
                          (e) => DropdownMenuItem<String?>(
                            value: e.key,
                            child: Text(e.value),
                          ),
                        ),
                      ],
                      onChanged: (v) => setSheetState(() => finishing = v),
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: minPriceCtrl,
                            keyboardType: TextInputType.number,
                            decoration: const InputDecoration(
                              labelText: AppStrings.filterMinPrice,
                            ),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: TextField(
                            controller: maxPriceCtrl,
                            keyboardType: TextInputType.number,
                            decoration: const InputDecoration(
                              labelText: AppStrings.filterMaxPrice,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: minAreaCtrl,
                            keyboardType: TextInputType.number,
                            decoration: const InputDecoration(
                              labelText: AppStrings.filterMinArea,
                            ),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: TextField(
                            controller: maxAreaCtrl,
                            keyboardType: TextInputType.number,
                            decoration: const InputDecoration(
                              labelText: AppStrings.filterMaxArea,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<String>(
                      initialValue: sort,
                      decoration: const InputDecoration(
                        labelText: AppStrings.filterSort,
                      ),
                      items: const [
                        DropdownMenuItem(
                          value: 'latest',
                          child: Text(AppStrings.sortLatest),
                        ),
                        DropdownMenuItem(
                          value: 'price_asc',
                          child: Text(AppStrings.sortPriceAsc),
                        ),
                        DropdownMenuItem(
                          value: 'price_desc',
                          child: Text(AppStrings.sortPriceDesc),
                        ),
                        DropdownMenuItem(
                          value: 'area_desc',
                          child: Text(AppStrings.sortAreaDesc),
                        ),
                      ],
                      onChanged: (v) =>
                          setSheetState(() => sort = v ?? 'latest'),
                    ),
                    const SizedBox(height: 16),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () {
                              ref.read(catalogFilterProvider.notifier).reset();
                              Navigator.pop(ctx, true);
                            },
                            child: const Text(AppStrings.filterReset),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: FilledButton(
                            onPressed: () {
                              ref.read(catalogFilterProvider.notifier).update(
                                    current.copyWith(
                                      locationId: locationId,
                                      clearLocation: locationId == null,
                                      category: category,
                                      clearCategory: category == null,
                                      finishingStatus: finishing,
                                      clearFinishing: finishing == null,
                                      minPrice: minPriceCtrl.text.trim(),
                                      maxPrice: maxPriceCtrl.text.trim(),
                                      minArea: minAreaCtrl.text.trim(),
                                      maxArea: maxAreaCtrl.text.trim(),
                                      sort: sort,
                                    ),
                                  );
                              Navigator.pop(ctx, true);
                            },
                            child: const Text(AppStrings.filterApply),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );

    if (applied == true && mounted) {
      await _fetch(reset: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    ref.listen<CatalogFilterState>(catalogFilterProvider, (prev, next) {
      if (_searchCtrl.text != next.q) {
        _searchCtrl.text = next.q;
      }
      if (prev != next) {
        _fetch(reset: true);
      }
    });

    final filter = ref.watch(catalogFilterProvider);
    final bootstrap = ref.watch(bootstrapProvider).asData?.value;
    final saved = ref.watch(savedListingsProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text(AppStrings.catalogTitle),
        actions: [
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 8),
            child: OutlinedButton.icon(
              onPressed: () => _openFilterSheet(bootstrap),
              icon: Icon(
                Icons.tune_rounded,
                size: 18,
                color: filter.hasExtraFilters
                    ? AppTokens.emerald
                    : AppTokens.obsidian,
              ),
              label: const Text(AppStrings.filterButton),
            ),
          ),
        ],
      ),
      body: Column(
        children: [
          Container(
            color: AppTokens.surface,
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
            child: Column(
              children: [
                TextField(
                  controller: _searchCtrl,
                  textInputAction: TextInputAction.search,
                  onSubmitted: (value) {
                    ref.read(catalogFilterProvider.notifier).setKeyword(value);
                  },
                  decoration: InputDecoration(
                    hintText: AppStrings.searchPlaceholder,
                    prefixIcon: const Icon(Icons.search_rounded),
                    suffixIcon: _searchCtrl.text.isNotEmpty
                        ? IconButton(
                            icon: const Icon(Icons.clear_rounded),
                            onPressed: () {
                              _searchCtrl.clear();
                              ref
                                  .read(catalogFilterProvider.notifier)
                                  .setKeyword('');
                            },
                          )
                        : null,
                  ),
                ),
                const SizedBox(height: 10),
                SegmentedButton<String>(
                  segments: const [
                    ButtonSegment(value: 'sale', label: Text(AppStrings.tabSale)),
                    ButtonSegment(
                      value: 'installment',
                      label: Text(AppStrings.tabInstallment),
                    ),
                    ButtonSegment(value: 'rent', label: Text(AppStrings.tabRent)),
                  ],
                  selected: {filter.section},
                  onSelectionChanged: (set) {
                    ref.read(catalogFilterProvider.notifier).setSection(set.first);
                  },
                ),
                if (filter.hasExtraFilters) ...[
                  const SizedBox(height: 8),
                  Align(
                    alignment: AlignmentDirectional.centerStart,
                    child: Wrap(
                      spacing: 6,
                      runSpacing: 6,
                      children: [
                        if (filter.locationId != null)
                          InputChip(
                            label: Text(
                              bootstrap?.locations
                                      .where((l) => l.id == filter.locationId)
                                      .firstOrNull
                                      ?.nameAr ??
                                  AppStrings.filterLocation,
                            ),
                            onDeleted: () => ref
                                .read(catalogFilterProvider.notifier)
                                .update(filter.copyWith(clearLocation: true)),
                          ),
                        if (filter.category != null)
                          InputChip(
                            label: Text(
                              bootstrap?.options.categories[filter.category] ??
                                  filter.category!,
                            ),
                            onDeleted: () => ref
                                .read(catalogFilterProvider.notifier)
                                .update(filter.copyWith(clearCategory: true)),
                          ),
                        if (filter.finishingStatus != null)
                          InputChip(
                            label: Text(
                              bootstrap?.options
                                      .finishingStatuses[filter.finishingStatus] ??
                                  filter.finishingStatus!,
                            ),
                            onDeleted: () => ref
                                .read(catalogFilterProvider.notifier)
                                .update(filter.copyWith(clearFinishing: true)),
                          ),
                        TextButton(
                          onPressed: () {
                            _searchCtrl.clear();
                            ref.read(catalogFilterProvider.notifier).reset();
                          },
                          child: const Text(AppStrings.filterReset),
                        ),
                      ],
                    ),
                  ),
                ],
              ],
            ),
          ),
          Expanded(
            child: _buildBody(saved),
          ),
        ],
      ),
    );
  }

  Widget _buildBody(SavedListingsState saved) {
    if (_loading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTokens.emerald),
      );
    }

    if (_error != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(_error!, textAlign: TextAlign.center),
              const SizedBox(height: 12),
              FilledButton(
                onPressed: () => _fetch(reset: true),
                child: const Text(AppStrings.retry),
              ),
            ],
          ),
        ),
      );
    }

    if (_items.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(
                Icons.search_off_rounded,
                size: 46,
                color: AppTokens.subtleInk,
              ),
              const SizedBox(height: 12),
              Text(
                AppStrings.catalogEmptyTitle,
                style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 6),
              Text(
                AppStrings.catalogEmptyBody,
                style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                      color: AppTokens.mutedInk,
                    ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 16),
              FilledButton(
                onPressed: () => context.go('/owners'),
                child: const Text(AppStrings.requestCallbackCta),
              ),
            ],
          ),
        ),
      );
    }

    return RefreshIndicator(
      color: AppTokens.emerald,
      onRefresh: () => _fetch(reset: true),
      child: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: _items.length + (_hasMore ? 1 : 0),
        itemBuilder: (context, index) {
          if (index == _items.length) {
            return Padding(
              padding: const EdgeInsets.only(top: 6, bottom: 20),
              child: OutlinedButton(
                onPressed: _loadingMore ? null : () => _fetch(reset: false),
                child: _loadingMore
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Text(AppStrings.loadMore),
              ),
            );
          }

          final item = _items[index];
          return Padding(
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
                if (!added && mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text(AppStrings.compareMaxHint)),
                  );
                }
              },
            ),
          );
        },
      ),
    );
  }
}
