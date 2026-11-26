import 'package:material_ui/material_ui.dart';

import '../../data/models/listing_models.dart';
import '../l10n/app_strings.dart';
import '../theme/app_tokens.dart';
import '../utils/installment_math.dart';
import 'arch_network_image.dart';

class ListingCard extends StatelessWidget {
  const ListingCard({
    super.key,
    required this.listing,
    required this.isFavorite,
    required this.isCompared,
    required this.onTap,
    required this.onToggleFavorite,
    required this.onToggleCompare,
  });

  final ListingSummary listing;
  final bool isFavorite;
  final bool isCompared;
  final VoidCallback onTap;
  final VoidCallback onToggleFavorite;
  final VoidCallback onToggleCompare;

  @override
  Widget build(BuildContext context) {
    final property = listing.property;
    final isRentedDisclosed =
        property.availabilityStatus == 'rented' && listing.disclosesActiveTenancy;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            AspectRatio(
              aspectRatio: 4 / 3,
              child: Stack(
                fit: StackFit.expand,
                children: [
                  ArchNetworkImage(
                    url: property.coverImage?.card,
                    fallbackLabel: property.categoryLabel,
                  ),
                  Positioned(
                    top: 10,
                    right: 10,
                    left: 10,
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Flexible(
                          child: Wrap(
                            spacing: 6,
                            runSpacing: 6,
                            children: [
                              _Badge(
                                label: listing.offerTypeLabel,
                                color: AppTokens.obsidian.withValues(alpha: 0.85),
                              ),
                              if (property.isReserved)
                                const _Badge(
                                  label: AppStrings.badgeReserved,
                                  color: AppTokens.danger,
                                )
                              else if (isRentedDisclosed)
                                const _Badge(
                                  label: AppStrings.badgeRentedDisclosed,
                                  color: AppTokens.brassDark,
                                )
                              else if (listing.acceptsInstallments)
                                const _Badge(
                                  label: AppStrings.badgeInstallment,
                                  color: AppTokens.emerald,
                                ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 8),
                        Material(
                          color: isFavorite
                              ? Colors.white
                              : AppTokens.obsidian.withValues(alpha: 0.65),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                            side: BorderSide(
                              color: isFavorite
                                  ? AppTokens.brass
                                  : Colors.white24,
                            ),
                          ),
                          child: InkWell(
                            borderRadius: BorderRadius.circular(12),
                            onTap: onToggleFavorite,
                            child: SizedBox(
                              width: 44,
                              height: 44,
                              child: Icon(
                                isFavorite
                                    ? Icons.favorite_rounded
                                    : Icons.favorite_border_rounded,
                                size: 20,
                                color: isFavorite ? AppTokens.brass : Colors.white,
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  if (property.photosCount > 1)
                    Positioned(
                      bottom: 10,
                      left: 10,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          color: AppTokens.obsidian.withValues(alpha: 0.8),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const Icon(
                              Icons.collections_outlined,
                              size: 13,
                              color: Colors.white,
                            ),
                            const SizedBox(width: 4),
                            Text(
                              '${property.photosCount}',
                              style: AppTokens.monoStyle(
                                fontSize: 11,
                                color: Colors.white,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Flexible(
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const Icon(
                              Icons.location_on_outlined,
                              size: 14,
                              color: AppTokens.brassDark,
                            ),
                            const SizedBox(width: 4),
                            Flexible(
                              child: Text(
                                property.location.nameAr,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: Theme.of(context)
                                    .textTheme
                                    .bodySmall
                                    ?.copyWith(
                                      color: AppTokens.brassDark,
                                      fontWeight: FontWeight.w600,
                                    ),
                              ),
                            ),
                          ],
                        ),
                      ),
                      Text(
                        property.code,
                        textDirection: TextDirection.ltr,
                        style: AppTokens.monoStyle(
                          fontSize: 12,
                          color: AppTokens.subtleInk,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    property.titleAr,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                          fontWeight: FontWeight.w600,
                          height: 1.3,
                        ),
                  ),
                  const SizedBox(height: 10),
                  Wrap(
                    spacing: 6,
                    runSpacing: 4,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    children: [
                      Text(
                        formatEgpString(listing.askingPrice),
                        textDirection: TextDirection.ltr,
                        style: AppTokens.monoStyle(
                          fontSize: 20,
                          fontWeight: FontWeight.w600,
                          color: AppTokens.emerald,
                        ),
                      ),
                      Text(
                        AppStrings.egp,
                        style: Theme.of(context).textTheme.labelMedium?.copyWith(
                              color: AppTokens.emerald,
                              fontWeight: FontWeight.w600,
                            ),
                      ),
                      if (listing.rentPeriodLabel != null &&
                          listing.rentPeriodLabel!.isNotEmpty)
                        Text(
                          '/ ${listing.rentPeriodLabel}',
                          style: Theme.of(context).textTheme.bodySmall?.copyWith(
                                color: AppTokens.mutedInk,
                              ),
                        ),
                      if (listing.isNegotiable)
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 2,
                          ),
                          decoration: BoxDecoration(
                            color: AppTokens.recess,
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Text(
                            AppStrings.negotiable,
                            style: Theme.of(context).textTheme.labelSmall,
                          ),
                        ),
                    ],
                  ),
                  if (listing.pricePerSqm != null) ...[
                    const SizedBox(height: 2),
                    Text(
                      '${formatEgpString(listing.pricePerSqm)} ${AppStrings.pricePerSqmSuffix}',
                      style: AppTokens.monoStyle(
                        fontSize: 11,
                        color: AppTokens.subtleInk,
                      ),
                    ),
                  ],
                  const SizedBox(height: 10),
                  const Divider(),
                  const SizedBox(height: 10),
                  Wrap(
                    spacing: 12,
                    runSpacing: 6,
                    children: [
                      _SpecPill(
                        icon: Icons.square_foot_rounded,
                        text:
                            '${formatEgpString(property.areaSqm)} ${AppStrings.sqm}',
                      ),
                      if (property.roomsCount != null)
                        _SpecPill(
                          icon: Icons.bed_outlined,
                          text:
                              '${property.roomsCount} ${AppStrings.roomsSuffix}',
                        ),
                      if (property.bathroomsCount != null)
                        _SpecPill(
                          icon: Icons.bathtub_outlined,
                          text:
                              '${property.bathroomsCount} ${AppStrings.bathsSuffix}',
                        ),
                      _SpecPill(
                        icon: Icons.format_paint_outlined,
                        text: property.finishingStatusLabel,
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(
                        child: FilledButton(
                          onPressed: onTap,
                          child: const Text(AppStrings.viewDetails),
                        ),
                      ),
                      const SizedBox(width: 8),
                      OutlinedButton.icon(
                        onPressed: onToggleCompare,
                        style: OutlinedButton.styleFrom(
                          backgroundColor: isCompared
                              ? AppTokens.emerald.withValues(alpha: 0.08)
                              : null,
                          side: BorderSide(
                            color: isCompared
                                ? AppTokens.emerald
                                : AppTokens.hairline,
                          ),
                        ),
                        icon: Icon(
                          Icons.balance_rounded,
                          size: 16,
                          color: isCompared
                              ? AppTokens.emerald
                              : AppTokens.mutedInk,
                        ),
                        label: Text(
                          isCompared
                              ? AppStrings.compareAdded
                              : AppStrings.compareAdd,
                          style: TextStyle(
                            color: isCompared
                                ? AppTokens.emerald
                                : AppTokens.obsidian,
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Badge extends StatelessWidget {
  const _Badge({required this.label, required this.color});

  final String label;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: color,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        label,
        style: Theme.of(context).textTheme.labelSmall?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w600,
            ),
      ),
    );
  }
}

class _SpecPill extends StatelessWidget {
  const _SpecPill({required this.icon, required this.text});

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 14, color: AppTokens.brassDark),
        const SizedBox(width: 4),
        Text(
          text,
          style: Theme.of(context).textTheme.bodySmall?.copyWith(
                color: AppTokens.mutedInk,
              ),
        ),
      ],
    );
  }
}
