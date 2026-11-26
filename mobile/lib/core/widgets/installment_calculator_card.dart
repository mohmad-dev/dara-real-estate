import 'package:material_ui/material_ui.dart';

import '../l10n/app_strings.dart';
import '../theme/app_tokens.dart';
import '../utils/installment_math.dart';

class InstallmentCalculatorCard extends StatefulWidget {
  const InstallmentCalculatorCard({
    super.key,
    this.initialPrice = 2200000,
    this.onBrowseMatching,
    this.compact = false,
  });

  final double initialPrice;
  final VoidCallback? onBrowseMatching;
  final bool compact;

  @override
  State<InstallmentCalculatorCard> createState() =>
      _InstallmentCalculatorCardState();
}

class _InstallmentCalculatorCardState extends State<InstallmentCalculatorCard> {
  late double _unitPrice;
  double _downPaymentPercent = 25;
  int _years = 5;
  bool _isQuarterly = false;

  @override
  void initState() {
    super.initState();
    _unitPrice = widget.initialPrice.clamp(500000, 10000000);
  }

  @override
  Widget build(BuildContext context) {
    final calc = calculateInstallment(
      unitPrice: _unitPrice,
      downPaymentPercent: _downPaymentPercent,
      years: _years,
      isQuarterly: _isQuarterly,
    );

    return Container(
      decoration: BoxDecoration(
        color: AppTokens.surface,
        borderRadius: BorderRadius.circular(AppTokens.radiusCard),
        border: Border.all(color: AppTokens.hairline),
      ),
      padding: EdgeInsets.all(widget.compact ? 16 : 20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            AppStrings.calcEyebrow,
            style: Theme.of(context).textTheme.labelMedium?.copyWith(
                  color: AppTokens.brassDark,
                  fontWeight: FontWeight.w600,
                ),
          ),
          const SizedBox(height: 4),
          Text(
            AppStrings.calcTitle,
            style: Theme.of(context).textTheme.titleMedium?.copyWith(
                  fontWeight: FontWeight.w700,
                  color: AppTokens.obsidian,
                ),
          ),
          const SizedBox(height: 16),

          // Unit Price Slider
          _SliderHeader(
            label: AppStrings.calcUnitPrice,
            valueText: '${formatEgp(_unitPrice)} ${AppStrings.egp}',
          ),
          Slider(
            value: _unitPrice,
            min: 500000,
            max: 10000000,
            divisions: 190,
            activeColor: AppTokens.emerald,
            onChanged: (v) => setState(() => _unitPrice = (v / 50000).round() * 50000),
          ),

          // Down Payment %
          _SliderHeader(
            label: AppStrings.calcDownPaymentPercent,
            valueText:
                '${_downPaymentPercent.round()}% (${formatEgp(calc.downPaymentAmount)} ${AppStrings.egp})',
          ),
          Slider(
            value: _downPaymentPercent,
            min: 10,
            max: 60,
            divisions: 10,
            activeColor: AppTokens.emerald,
            onChanged: (v) => setState(() => _downPaymentPercent = v),
          ),

          // Repayment Years
          _SliderHeader(
            label: AppStrings.calcYears,
            valueText: '$_years ${AppStrings.calcYearsUnit}',
          ),
          Slider(
            value: _years.toDouble(),
            min: 1,
            max: 8,
            divisions: 7,
            activeColor: AppTokens.emerald,
            onChanged: (v) => setState(() => _years = v.round()),
          ),

          const SizedBox(height: 8),
          SegmentedButton<bool>(
            segments: const [
              ButtonSegment<bool>(
                value: false,
                label: Text(AppStrings.calcMonthly),
              ),
              ButtonSegment<bool>(
                value: true,
                label: Text(AppStrings.calcQuarterly),
              ),
            ],
            selected: {_isQuarterly},
            onSelectionChanged: (set) {
              setState(() => _isQuarterly = set.first);
            },
          ),
          const SizedBox(height: 16),

          // Result Panel
          Container(
            decoration: BoxDecoration(
              color: AppTokens.obsidian,
              borderRadius: BorderRadius.circular(14),
            ),
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  AppStrings.calcEstimatedInstallment,
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                        color: Colors.white70,
                      ),
                ),
                const SizedBox(height: 6),
                Row(
                  textDirection: TextDirection.ltr,
                  mainAxisAlignment: MainAxisAlignment.end,
                  crossAxisAlignment: CrossAxisAlignment.baseline,
                  textBaseline: TextBaseline.alphabetic,
                  children: [
                    Text(
                      formatEgp(calc.periodicInstallment),
                      style: AppTokens.monoStyle(
                        fontSize: 26,
                        fontWeight: FontWeight.w600,
                        color: AppTokens.brass,
                      ),
                    ),
                    const SizedBox(width: 6),
                    Text(
                      '${AppStrings.egp} / ${_isQuarterly ? AppStrings.calcQuarterly : AppStrings.calcMonthly}',
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(
                            color: Colors.white70,
                          ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                const Divider(color: Color(0xFF28302E)),
                const SizedBox(height: 10),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      AppStrings.calcFinancedBalance,
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(
                            color: Colors.white70,
                          ),
                    ),
                    Text(
                      '${formatEgp(calc.financedBalance)} ${AppStrings.egp}',
                      textDirection: TextDirection.ltr,
                      style: AppTokens.monoStyle(
                        fontSize: 13,
                        color: Colors.white,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 4),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      AppStrings.installmentsCountLabel,
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(
                            color: Colors.white70,
                          ),
                    ),
                    Text(
                      '${calc.installmentsCount} ${AppStrings.calcInstallmentsCount}',
                      style: AppTokens.monoStyle(
                        fontSize: 13,
                        color: Colors.white,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),

          if (widget.onBrowseMatching != null) ...[
            const SizedBox(height: 14),
            FilledButton.icon(
              onPressed: widget.onBrowseMatching,
              icon: const Icon(Icons.calculate_outlined, size: 18),
              label: const Text(AppStrings.calcBrowseMatching),
            ),
          ],
          const SizedBox(height: 10),
          Text(
            AppStrings.calcDisclaimer,
            style: Theme.of(context).textTheme.bodySmall?.copyWith(
                  color: AppTokens.subtleInk,
                  fontSize: 11,
                ),
          ),
        ],
      ),
    );
  }
}

class _SliderHeader extends StatelessWidget {
  const _SliderHeader({required this.label, required this.valueText});

  final String label;
  final String valueText;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          label,
          style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                fontWeight: FontWeight.w500,
              ),
        ),
        Text(
          valueText,
          style: AppTokens.monoStyle(
            fontSize: 13,
            fontWeight: FontWeight.w600,
            color: AppTokens.emerald,
          ),
        ),
      ],
    );
  }
}
