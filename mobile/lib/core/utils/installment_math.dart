class InstallmentCalculation {
  const InstallmentCalculation({
    required this.downPaymentAmount,
    required this.financedBalance,
    required this.installmentsCount,
    required this.periodicInstallment,
  });

  final double downPaymentAmount;
  final double financedBalance;
  final int installmentsCount;
  final double periodicInstallment;
}

InstallmentCalculation calculateInstallment({
  required double unitPrice,
  required double downPaymentPercent,
  required int years,
  required bool isQuarterly,
}) {
  final safePrice = unitPrice < 0 ? 0.0 : unitPrice;
  final safePercent = downPaymentPercent.clamp(0.0, 90.0);
  final safeYears = years < 1 ? 1 : years;

  final downPaymentAmount = safePrice * (safePercent / 100.0);
  final financedBalance = (safePrice - downPaymentAmount).clamp(0.0, safePrice);
  final installmentsPerYear = isQuarterly ? 4 : 12;
  final installmentsCount = safeYears * installmentsPerYear;
  final periodicInstallment =
      installmentsCount > 0 ? financedBalance / installmentsCount : 0.0;

  return InstallmentCalculation(
    downPaymentAmount: downPaymentAmount,
    financedBalance: financedBalance,
    installmentsCount: installmentsCount,
    periodicInstallment: periodicInstallment,
  );
}

String formatEgp(num value) {
  final rounded = value.round();
  final digits = rounded.abs().toString();
  final buffer = StringBuffer();
  for (var i = 0; i < digits.length; i++) {
    final posFromRight = digits.length - i;
    if (i > 0 && posFromRight % 3 == 0) {
      buffer.write(',');
    }
    buffer.write(digits[i]);
  }
  return rounded < 0 ? '-$buffer' : buffer.toString();
}

String formatEgpString(String? rawValue) {
  if (rawValue == null || rawValue.trim().isEmpty) {
    return '0';
  }
  final parsed = double.tryParse(rawValue.trim());
  if (parsed == null) {
    return rawValue;
  }
  return formatEgp(parsed);
}
