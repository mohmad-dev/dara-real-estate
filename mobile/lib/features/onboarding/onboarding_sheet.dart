import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/l10n/app_strings.dart';
import '../../core/theme/app_tokens.dart';
import '../../data/models/bootstrap_models.dart';
import '../../state/app_providers.dart';

Future<void> showConciergeOnboardingSheet(
  BuildContext context,
  WidgetRef ref, {
  List<LocationItem> locations = const [],
}) async {
  await showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    backgroundColor: AppTokens.canvas,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
    ),
    builder: (ctx) => _ConciergeSheetContent(
      parentContext: context,
      locations: locations,
    ),
  );
}

class _ConciergeSheetContent extends ConsumerStatefulWidget {
  const _ConciergeSheetContent({
    required this.parentContext,
    required this.locations,
  });

  final BuildContext parentContext;
  final List<LocationItem> locations;

  @override
  ConsumerState<_ConciergeSheetContent> createState() =>
      _ConciergeSheetContentState();
}

class _ConciergeSheetContentState
    extends ConsumerState<_ConciergeSheetContent> {
  int _step = 1;
  String _intent = 'buy';
  int? _locationId;
  bool _installmentsOnly = false;

  Future<void> _markSeen() async {
    await ref
        .read(sharedPreferencesProvider)
        .setBool('dara_onboarding_v1_done', true);
  }

  Future<void> _goCatalog() async {
    HapticFeedback.selectionClick();
    await _markSeen();
    final section = _intent == 'rent'
        ? 'rent'
        : (_installmentsOnly ? 'installment' : 'sale');
    ref.read(catalogFilterProvider.notifier).update(
          CatalogFilterState(
            section: section,
            locationId: _locationId,
          ),
        );
    if (mounted) Navigator.pop(context);
    if (widget.parentContext.mounted) {
      widget.parentContext.go('/catalog');
    }
  }

  @override
  Widget build(BuildContext context) {
    final featuredLocations = widget.locations
        .where((l) => l.type == 'district' || l.slug == 'new-beni-suef')
        .take(8)
        .toList();

    return Padding(
      padding: EdgeInsets.fromLTRB(
        18,
        16,
        18,
        MediaQuery.of(context).padding.bottom + 20,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              if (_step == 2)
                TextButton.icon(
                  onPressed: () => setState(() => _step = 1),
                  icon: const Icon(Icons.arrow_forward_ios_rounded, size: 14),
                  label: const Text('رجوع'),
                )
              else
                const SizedBox(width: 60),
              Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: AppTokens.hairline,
                  borderRadius: BorderRadius.circular(99),
                ),
              ),
              TextButton(
                onPressed: () async {
                  await _markSeen();
                  if (context.mounted) Navigator.pop(context);
                },
                child: const Text(AppStrings.onboardingSkip),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            _step == 1
                ? AppStrings.onboardingTitle
                : AppStrings.onboardingStep2Title,
            style: Theme.of(context).textTheme.titleLarge?.copyWith(
                  fontWeight: FontWeight.w700,
                ),
          ),
          const SizedBox(height: 4),
          Text(
            AppStrings.onboardingSubtitle,
            style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                  color: AppTokens.mutedInk,
                ),
          ),
          const SizedBox(height: 16),
          if (_step == 1) ...[
            _IntentCard(
              icon: Icons.home_work_outlined,
              title: AppStrings.onboardingBuy,
              subtitle: AppStrings.onboardingBuySub,
              onTap: () {
                HapticFeedback.selectionClick();
                setState(() {
                  _intent = 'buy';
                  _step = 2;
                });
              },
            ),
            const SizedBox(height: 10),
            _IntentCard(
              icon: Icons.key_outlined,
              title: AppStrings.onboardingRent,
              subtitle: AppStrings.onboardingRentSub,
              onTap: () {
                HapticFeedback.selectionClick();
                setState(() {
                  _intent = 'rent';
                  _installmentsOnly = false;
                  _step = 2;
                });
              },
            ),
            const SizedBox(height: 10),
            _IntentCard(
              icon: Icons.add_business_outlined,
              title: AppStrings.onboardingSell,
              subtitle: AppStrings.onboardingSellSub,
              onTap: () async {
                HapticFeedback.selectionClick();
                await _markSeen();
                if (context.mounted) Navigator.pop(context);
                if (widget.parentContext.mounted) {
                  widget.parentContext.go('/owners');
                }
              },
            ),
            const SizedBox(height: 10),
            _IntentCard(
              icon: Icons.view_in_ar_rounded,
              title: AppStrings.onboardingMap,
              subtitle: AppStrings.onboardingMapSub,
              accentDark: true,
              onTap: () async {
                HapticFeedback.selectionClick();
                await _markSeen();
                if (context.mounted) Navigator.pop(context);
                if (widget.parentContext.mounted) {
                  widget.parentContext.go('/map');
                }
              },
            ),
          ] else ...[
            if (featuredLocations.isNotEmpty) ...[
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  ChoiceChip(
                    label: const Text(AppStrings.filterAllLocations),
                    selected: _locationId == null,
                    onSelected: (_) => setState(() => _locationId = null),
                  ),
                  for (final loc in featuredLocations)
                    ChoiceChip(
                      label: Text(loc.nameAr),
                      selected: _locationId == loc.id,
                      onSelected: (_) => setState(() => _locationId = loc.id),
                    ),
                ],
              ),
              const SizedBox(height: 14),
            ],
            if (_intent == 'buy') ...[
              Row(
                children: [
                  Expanded(
                    child: ChoiceChip(
                      label: const Center(child: Text('كاش / نقدي')),
                      selected: !_installmentsOnly,
                      onSelected: (_) =>
                          setState(() => _installmentsOnly = false),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: ChoiceChip(
                      label: const Center(child: Text('بالتقسيط')),
                      selected: _installmentsOnly,
                      onSelected: (_) =>
                          setState(() => _installmentsOnly = true),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
            ],
            FilledButton(
              onPressed: _goCatalog,
              child: const Text(AppStrings.onboardingShowUnits),
            ),
          ],
        ],
      ),
    );
  }
}

class _IntentCard extends StatelessWidget {
  const _IntentCard({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
    this.accentDark = false,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;
  final bool accentDark;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: accentDark ? AppTokens.emerald : AppTokens.surface,
      borderRadius: BorderRadius.circular(16),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(16),
            border: Border.all(
              color: accentDark ? AppTokens.brass : AppTokens.hairline,
            ),
          ),
          child: Row(
            children: [
              CircleAvatar(
                radius: 22,
                backgroundColor: accentDark
                    ? AppTokens.brass.withValues(alpha: 0.2)
                    : AppTokens.recess,
                child: Icon(
                  icon,
                  color: accentDark ? AppTokens.brass : AppTokens.emerald,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: Theme.of(context).textTheme.titleSmall?.copyWith(
                            fontWeight: FontWeight.w700,
                            color: accentDark ? Colors.white : AppTokens.obsidian,
                          ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      subtitle,
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(
                            color: accentDark
                                ? Colors.white70
                                : AppTokens.mutedInk,
                          ),
                    ),
                  ],
                ),
              ),
              Icon(
                Icons.chevron_left_rounded,
                color: accentDark ? AppTokens.brass : AppTokens.mutedInk,
              ),
            ],
          ),
        ),
      ),
    );
  }
}
