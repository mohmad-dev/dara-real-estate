import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/l10n/app_strings.dart';
import '../../core/theme/app_tokens.dart';
import '../../data/models/bootstrap_models.dart';
import '../../data/repositories/public_repository.dart';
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
  String _goal = 'buy';
  int? _maxBudget;
  bool _loading = false;
  String? _error;
  MatchListingsResponse? _matchResponse;

  Future<void> _markSeen() async {
    await ref
        .read(sharedPreferencesProvider)
        .setBool('dara_matcher_v2_done', true);
  }

  Future<void> _runMatch(int? locationId) async {
    HapticFeedback.selectionClick();
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final res = await ref.read(publicRepositoryProvider).matchListings(
            goal: _goal,
            maxBudget: _maxBudget,
            locationId: locationId,
          );
      await _markSeen();
      if (!mounted) return;
      setState(() {
        _matchResponse = res;
        _loading = false;
        _step = 4;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = 'تعذر تحميل الترشيحات، حاول مرة أخرى.';
      });
    }
  }

  List<({int? value, String label})> get _budgetOptions {
    if (_goal == 'rent') {
      return const [
        (value: 10000, label: 'حتى ١٠ آلاف ج.م / شهر'),
        (value: 20000, label: 'حتى ٢٠ ألف ج.م / شهر'),
        (value: 35000, label: 'حتى ٣٥ ألف ج.م / شهر'),
        (value: null, label: 'كل الميزانيات المتاحة'),
      ];
    }

    return const [
      (value: 1500000, label: 'حتى ١.٥ مليون ج.م'),
      (value: 2500000, label: 'حتى ٢.٥ مليون ج.م'),
      (value: 4000000, label: 'حتى ٤ مليون ج.م'),
      (value: null, label: 'كل الميزانيات المتاحة'),
    ];
  }

  String get _stepTitle {
    return switch (_step) {
      1 => 'ما هو هدفك اليوم في بني سويف؟',
      2 => 'ما هي الميزانية المناسبة لك؟',
      3 => 'في أي حي تفضل البحث؟',
      _ => 'أفضل ٣ ترشيحات مناسبة لك',
    };
  }

  @override
  Widget build(BuildContext context) {
    final featuredLocations = widget.locations
        .where((l) => l.type == 'district' || l.slug == 'new-beni-suef')
        .take(8)
        .toList();

    return ConstrainedBox(
      constraints: BoxConstraints(
        maxHeight: MediaQuery.of(context).size.height * 0.88,
      ),
      child: Padding(
        padding: EdgeInsets.fromLTRB(
          18,
          14,
          18,
          MediaQuery.of(context).padding.bottom + 18,
        ),
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  if (_step > 1 && _step <= 3)
                    TextButton.icon(
                      onPressed: () => setState(() => _step--),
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
              const SizedBox(height: 6),
              Text(
                _step <= 3
                    ? 'مستشار دارا الذكي • خطوة $_step من ٣'
                    : 'مستشار دارا الذكي',
                style: Theme.of(context).textTheme.labelMedium?.copyWith(
                      color: AppTokens.brass,
                      fontWeight: FontWeight.w700,
                    ),
              ),
              const SizedBox(height: 4),
              Text(
                _stepTitle,
                style: Theme.of(context).textTheme.titleLarge?.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
              ),
              const SizedBox(height: 14),
              if (_error != null) ...[
                Text(
                  _error!,
                  style: const TextStyle(color: AppTokens.danger, fontSize: 13),
                ),
                const SizedBox(height: 10),
              ],
              if (_step == 1) ...[
                _IntentCard(
                  icon: Icons.home_work_outlined,
                  title: 'أشتري شقة أو فيلا (كاش)',
                  subtitle: 'وحدات جاهزة بسعر واضح ومؤكد',
                  onTap: () {
                    HapticFeedback.selectionClick();
                    setState(() {
                      _goal = 'buy';
                      _step = 2;
                    });
                  },
                ),
                const SizedBox(height: 10),
                _IntentCard(
                  icon: Icons.payments_outlined,
                  title: 'أشتري بالتقسيط',
                  subtitle: 'خطط مقدم وقسط مريحة ومعلنة',
                  onTap: () {
                    HapticFeedback.selectionClick();
                    setState(() {
                      _goal = 'installment';
                      _step = 2;
                    });
                  },
                ),
                const SizedBox(height: 10),
                _IntentCard(
                  icon: Icons.key_outlined,
                  title: 'أستأجر سكن أو محل',
                  subtitle: 'وحدات جاهزة للسكن أو النشاط التجاري',
                  onTap: () {
                    HapticFeedback.selectionClick();
                    setState(() {
                      _goal = 'rent';
                      _step = 2;
                    });
                  },
                ),
                const SizedBox(height: 10),
                _IntentCard(
                  icon: Icons.add_business_outlined,
                  title: AppStrings.onboardingSell,
                  subtitle: AppStrings.onboardingSellSub,
                  accentDark: true,
                  onTap: () async {
                    HapticFeedback.selectionClick();
                    await _markSeen();
                    if (context.mounted) Navigator.pop(context);
                    if (widget.parentContext.mounted) {
                      widget.parentContext.go('/owners');
                    }
                  },
                ),
              ] else if (_step == 2) ...[
                for (final opt in _budgetOptions) ...[
                  _IntentCard(
                    icon: Icons.account_balance_wallet_outlined,
                    title: opt.label,
                    subtitle: 'اضغط لاختيار هذه الميزانية',
                    onTap: () {
                      HapticFeedback.selectionClick();
                      setState(() {
                        _maxBudget = opt.value;
                        _step = 3;
                      });
                    },
                  ),
                  const SizedBox(height: 8),
                ],
              ] else if (_step == 3) ...[
                if (_loading)
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 28),
                    child: Center(child: CircularProgressIndicator()),
                  )
                else
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      FilledButton(
                        onPressed: () => _runMatch(null),
                        child: const Text(AppStrings.filterAllLocations),
                      ),
                      for (final loc in featuredLocations)
                        OutlinedButton(
                          onPressed: () => _runMatch(loc.id),
                          child: Text(loc.nameAr),
                        ),
                    ],
                  ),
              ] else ...[
                if (_matchResponse != null && !_matchResponse!.hasExactMatch)
                  Container(
                    margin: const EdgeInsets.only(bottom: 12),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: AppTokens.brass.withValues(alpha: 0.14),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                        color: AppTokens.brass.withValues(alpha: 0.5),
                      ),
                    ),
                    child: const Text(
                      'لم نجد تطابقاً كاملاً ١٠٠٪، فاخترنا لك أقرب ٣ بدائل ذكية في بني سويف:',
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
                    ),
                  ),
                for (final item in (_matchResponse?.items ?? const <MatchedListingItem>[]))
                  Container(
                    margin: const EdgeInsets.only(bottom: 10),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: AppTokens.surface,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: AppTokens.hairline),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 8,
                                vertical: 3,
                              ),
                              decoration: BoxDecoration(
                                color: AppTokens.brass,
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: Text(
                                'تطابق ${item.matchPercent}%',
                                style: const TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  color: AppTokens.obsidian,
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                item.listing.property.location.nameAr,
                                style: const TextStyle(
                                  fontSize: 12,
                                  color: AppTokens.mutedInk,
                                ),
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            Text(
                              item.listing.property.code,
                              style: const TextStyle(
                                fontSize: 11,
                                color: AppTokens.mutedInk,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Text(
                          item.listing.property.titleAr,
                          style: const TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w700,
                          ),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 4),
                        Text(
                          '${(double.tryParse(item.listing.askingPrice) ?? 0).toStringAsFixed(0)} ج.م',
                          style: const TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w800,
                            color: AppTokens.emerald,
                          ),
                        ),
                        if (item.reasons.isNotEmpty) ...[
                          const SizedBox(height: 6),
                          Wrap(
                            spacing: 6,
                            runSpacing: 4,
                            children: [
                              for (final r in item.reasons)
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 8,
                                    vertical: 2,
                                  ),
                                  decoration: BoxDecoration(
                                    color: AppTokens.canvas,
                                    borderRadius: BorderRadius.circular(6),
                                    border: Border.all(color: AppTokens.hairline),
                                  ),
                                  child: Text(
                                    r,
                                    style: const TextStyle(fontSize: 11),
                                  ),
                                ),
                            ],
                          ),
                        ],
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton.icon(
                                onPressed: () {
                                  Navigator.pop(context);
                                  if (widget.parentContext.mounted) {
                                    widget.parentContext.go('/map');
                                  }
                                },
                                icon: const Icon(Icons.view_in_ar_rounded, size: 16),
                                label: const Text('الخريطة 3D'),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: FilledButton(
                                onPressed: () {
                                  Navigator.pop(context);
                                  if (widget.parentContext.mounted) {
                                    widget.parentContext.push(
                                      '/listing/${item.listing.property.code}',
                                    );
                                  }
                                },
                                child: const Text('التفاصيل'),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                const SizedBox(height: 6),
                if (_matchResponse != null &&
                    _matchResponse!.whatsappUrl.isNotEmpty)
                  FilledButton.icon(
                    onPressed: () async {
                      final uri = Uri.tryParse(_matchResponse!.whatsappUrl);
                      if (uri != null) {
                        await launchUrl(
                          uri,
                          mode: LaunchMode.externalApplication,
                        );
                      }
                    },
                    icon: const Icon(Icons.chat_outlined, size: 18),
                    label: const Text('تواصل واتساب بالـ ٣ ترشيحات جاهزة'),
                  ),
                const SizedBox(height: 6),
                TextButton(
                  onPressed: () {
                    setState(() {
                      _step = 1;
                      _matchResponse = null;
                    });
                  },
                  child: const Text('ابدأ من جديد'),
                ),
              ],
            ],
          ),
        ),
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
