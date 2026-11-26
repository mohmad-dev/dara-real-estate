import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/l10n/app_strings.dart';
import '../../core/theme/app_tokens.dart';
import '../../core/utils/installment_math.dart';
import '../../core/widgets/listing_card.dart';
import '../../data/models/listing_models.dart';
import '../../state/app_providers.dart';

class FavoritesScreen extends ConsumerStatefulWidget {
  const FavoritesScreen({super.key});

  @override
  ConsumerState<FavoritesScreen> createState() => _FavoritesScreenState();
}

class _FavoritesScreenState extends ConsumerState<FavoritesScreen> {
  Future<List<ListingSummary>>? _syncFuture;

  Future<List<ListingSummary>> _syncCodes(List<String> codes) async {
    if (codes.isEmpty) {
      return const [];
    }
    final res = await ref
        .read(publicRepositoryProvider)
        .fetchListings(codes: codes, perPage: 30);
    return res.items;
  }

  @override
  Widget build(BuildContext context) {
    final saved = ref.watch(savedListingsProvider);
    final allCodes = saved.allSavedCodes;
    _syncFuture ??= _syncCodes(allCodes);

    ref.listen<SavedListingsState>(savedListingsProvider, (prev, next) {
      if (prev?.allSavedCodes.join(',') != next.allSavedCodes.join(',')) {
        setState(() {
          _syncFuture = _syncCodes(next.allSavedCodes);
        });
      }
    });

    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text(AppStrings.favoritesTitle),
          actions: [
            if (allCodes.isNotEmpty)
              TextButton(
                onPressed: () =>
                    ref.read(savedListingsProvider.notifier).clearAll(),
                child: const Text(AppStrings.clearAll),
              ),
          ],
          bottom: TabBar(
            labelColor: AppTokens.emerald,
            indicatorColor: AppTokens.emerald,
            tabs: [
              Tab(text: '${AppStrings.savedTab} (${saved.favoriteCodes.length})'),
              Tab(text: '${AppStrings.compareTab} (${saved.compareCodes.length}/3)'),
            ],
          ),
        ),
        body: allCodes.isEmpty
            ? _EmptyFavorites(onBrowse: () => context.go('/catalog'))
            : FutureBuilder<List<ListingSummary>>(
                future: _syncFuture,
                builder: (context, snapshot) {
                  if (snapshot.connectionState == ConnectionState.waiting) {
                    return const Center(
                      child:
                          CircularProgressIndicator(color: AppTokens.emerald),
                    );
                  }
                  if (snapshot.hasError) {
                    return Center(
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(snapshot.error.toString()),
                          const SizedBox(height: 12),
                          FilledButton(
                            onPressed: () => setState(() {
                              _syncFuture = _syncCodes(allCodes);
                            }),
                            child: const Text(AppStrings.retry),
                          ),
                        ],
                      ),
                    );
                  }

                  final loaded = snapshot.data ?? const [];
                  final favItems = loaded
                      .where((l) => saved.isFavorite(l.property.code))
                      .toList();
                  final cmpItems = loaded
                      .where((l) => saved.isCompared(l.property.code))
                      .toList();

                  return TabBarView(
                    children: [
                      favItems.isEmpty
                          ? _EmptyFavorites(
                              onBrowse: () => context.go('/catalog'),
                            )
                          : ListView.builder(
                              padding: const EdgeInsets.all(16),
                              itemCount: favItems.length,
                              itemBuilder: (context, i) {
                                final item = favItems[i];
                                return Padding(
                                  padding: const EdgeInsets.only(bottom: 14),
                                  child: ListingCard(
                                    listing: item,
                                    isFavorite: true,
                                    isCompared:
                                        saved.isCompared(item.property.code),
                                    onTap: () => context.push(
                                      '/listings/${item.property.code}?offer_type=${item.offerType}',
                                    ),
                                    onToggleFavorite: () => ref
                                        .read(savedListingsProvider.notifier)
                                        .toggleFavorite(item.property.code),
                                    onToggleCompare: () => ref
                                        .read(savedListingsProvider.notifier)
                                        .toggleCompare(item.property.code),
                                  ),
                                );
                              },
                            ),
                      _CompareTable(items: cmpItems),
                    ],
                  );
                },
              ),
      ),
    );
  }
}

class _EmptyFavorites extends StatelessWidget {
  const _EmptyFavorites({required this.onBrowse});

  final VoidCallback onBrowse;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.favorite_border_rounded,
              size: 48,
              color: AppTokens.subtleInk,
            ),
            const SizedBox(height: 12),
            Text(
              AppStrings.favoritesEmptyTitle,
              style: Theme.of(context).textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.w700,
                  ),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 6),
            Text(
              AppStrings.favoritesEmptyBody,
              style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                    color: AppTokens.mutedInk,
                  ),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 16),
            FilledButton(
              onPressed: onBrowse,
              child: const Text(AppStrings.viewAll),
            ),
          ],
        ),
      ),
    );
  }
}

class _CompareTable extends StatelessWidget {
  const _CompareTable({required this.items});

  final List<ListingSummary> items;

  @override
  Widget build(BuildContext context) {
    if (items.isEmpty) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(24),
          child: Text(AppStrings.compareMaxHint),
        ),
      );
    }

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      scrollDirection: Axis.horizontal,
      child: DataTable(
        headingRowColor: WidgetStateProperty.all(AppTokens.recess),
        border: TableBorder.all(color: AppTokens.hairline),
        columns: [
          const DataColumn(label: Text('المعيار')),
          ...items.map(
            (e) => DataColumn(
              label: Text(
                e.property.code,
                style: AppTokens.monoStyle(fontWeight: FontWeight.w600),
              ),
            ),
          ),
        ],
        rows: [
          DataRow(
            cells: [
              const DataCell(Text('العقار')),
              ...items.map(
                (e) => DataCell(
                  SizedBox(
                    width: 150,
                    child: Text(
                      e.property.titleAr,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ),
              ),
            ],
          ),
          DataRow(
            cells: [
              const DataCell(Text(AppStrings.offerTypeLabel)),
              ...items.map((e) => DataCell(Text(e.offerTypeLabel))),
            ],
          ),
          DataRow(
            cells: [
              const DataCell(Text(AppStrings.askingPriceLabel)),
              ...items.map(
                (e) => DataCell(
                  Text(
                    '${formatEgpString(e.askingPrice)} ${AppStrings.egp}',
                    style: AppTokens.monoStyle(color: AppTokens.emerald),
                  ),
                ),
              ),
            ],
          ),
          DataRow(
            cells: [
              const DataCell(Text(AppStrings.areaLabel)),
              ...items.map(
                (e) => DataCell(
                  Text(
                    '${formatEgpString(e.property.areaSqm)} ${AppStrings.sqm}',
                  ),
                ),
              ),
            ],
          ),
          DataRow(
            cells: [
              const DataCell(Text(AppStrings.filterLocation)),
              ...items.map((e) => DataCell(Text(e.property.location.nameAr))),
            ],
          ),
          DataRow(
            cells: [
              const DataCell(Text(AppStrings.finishingLabel)),
              ...items
                  .map((e) => DataCell(Text(e.property.finishingStatusLabel))),
            ],
          ),
          DataRow(
            cells: [
              const DataCell(Text(AppStrings.acceptsInstallmentsLabel)),
              ...items.map(
                (e) => DataCell(
                  Text(e.acceptsInstallments ? AppStrings.yes : AppStrings.no),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
