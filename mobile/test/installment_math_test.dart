import 'package:brokerage_mobile/core/utils/installment_math.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('Installment math & EGP formatting', () {
    test('calculates monthly installments accurately', () {
      final result = calculateInstallment(
        unitPrice: 2000000,
        downPaymentPercent: 25,
        years: 5,
        isQuarterly: false,
      );

      expect(result.downPaymentAmount, 500000);
      expect(result.financedBalance, 1500000);
      expect(result.installmentsCount, 60);
      expect(result.periodicInstallment, 25000);
    });

    test('calculates quarterly installments accurately', () {
      final result = calculateInstallment(
        unitPrice: 4000000,
        downPaymentPercent: 20,
        years: 4,
        isQuarterly: true,
      );

      expect(result.downPaymentAmount, 800000);
      expect(result.financedBalance, 3200000);
      expect(result.installmentsCount, 16);
      expect(result.periodicInstallment, 200000);
    });

    test('formats EGP currency strings with thousands separators', () {
      expect(formatEgp(2450000), '2,450,000');
      expect(formatEgpString('1650000.00'), '1,650,000');
      expect(formatEgpString(null), '0');
    });
  });
}
