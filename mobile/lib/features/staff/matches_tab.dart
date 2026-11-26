import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/l10n/app_strings.dart';
import '../../core/theme/app_tokens.dart';
import '../../data/models/staff_models.dart';
import '../../state/app_providers.dart';
import '../listings/listing_detail_screen.dart';

class MatchesTab extends ConsumerStatefulWidget {
  const MatchesTab({super.key});

  @override
  ConsumerState<MatchesTab> createState() => _MatchesTabState();
}

class _MatchesTabState extends ConsumerState<MatchesTab> {
  late Future<List<StaffMatchItem>> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(staffRepositoryProvider).fetchMatches();
  }

  String _criterionLabel(String key) {
    return switch (key) {
      'location' => 'المنطقة',
      'budget' => 'الميزانية',
      'category' => 'نوع العقار',
      'offer_type' => 'نوع العرض',
      'area' => 'المساحة',
      _ => key,
    };
  }

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      color: AppTokens.emerald,
      onRefresh: () async {
        setState(() {
          _future = ref.read(staffRepositoryProvider).fetchMatches();
        });
        await _future;
      },
      child: FutureBuilder<List<StaffMatchItem>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(
              child: CircularProgressIndicator(color: AppTokens.emerald),
            );
          }
          if (snapshot.hasError) {
            return Center(child: Text(snapshot.error.toString()));
          }
          final items = snapshot.data ?? const [];
          if (items.isEmpty) {
            return const Center(child: Text(AppStrings.staffMatchesEmpty));
          }

          return ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: items.length,
            separatorBuilder: (context, index) => const SizedBox(height: 10),
            itemBuilder: (context, index) {
              final item = items[index];
              final isHigh = item.score >= 80;
              return Card(
                child: InkWell(
                  borderRadius: BorderRadius.circular(16),
                  onTap: () {
                    Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => ListingDetailScreen(
                          code: item.listing.property.code,
                          offerType: item.listing.offerType,
                        ),
                      ),
                    );
                  },
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Expanded(
                              child: Text(
                                '${item.customerName} (${item.customerMaskedPhone})',
                                style: Theme.of(context)
                                    .textTheme
                                    .titleSmall
                                    ?.copyWith(fontWeight: FontWeight.w700),
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: isHigh
                                    ? AppTokens.emerald
                                    : AppTokens.brass,
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: Text(
                                '${AppStrings.matchScorePrefix} ${item.score}%',
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Text(
                          '${item.listing.property.code} • ${item.listing.property.titleAr}',
                          style: const TextStyle(fontWeight: FontWeight.w600),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          '${item.listing.property.location.nameAr} • ${item.listing.askingPrice} ${AppStrings.egp}',
                          style: const TextStyle(
                            color: AppTokens.mutedInk,
                            fontSize: 13,
                          ),
                        ),
                        if (item.matchedCriteria.isNotEmpty) ...[
                          const SizedBox(height: 8),
                          Wrap(
                            spacing: 6,
                            runSpacing: 4,
                            children: item.matchedCriteria
                                .map(
                                  (c) => Chip(
                                    label: Text(
                                      _criterionLabel(c),
                                      style: const TextStyle(fontSize: 11),
                                    ),
                                    visualDensity: VisualDensity.compact,
                                  ),
                                )
                                .toList(),
                          ),
                        ],
                      ],
                    ),
                  ),
                ),
              );
            },
          );
        },
      ),
    );
  }
}
