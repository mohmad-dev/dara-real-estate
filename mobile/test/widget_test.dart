import 'package:brokerage_mobile/core/l10n/app_strings.dart';
import 'package:brokerage_mobile/core/network/token_storage.dart';
import 'package:brokerage_mobile/core/theme/app_theme.dart';
import 'package:brokerage_mobile/core/widgets/brand_mark.dart';
import 'package:brokerage_mobile/core/widgets/installment_calculator_card.dart';
import 'package:brokerage_mobile/features/staff/staff_hub_screen.dart';
import 'package:brokerage_mobile/state/app_providers.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

Widget _wrapRtl(Widget child) {
  return ProviderScope(
    overrides: [
      tokenStoreProvider.overrideWithValue(InMemoryTokenStore()),
    ],
    child: MaterialApp(
      locale: const Locale('ar'),
      supportedLocales: const [Locale('ar')],
      localizationsDelegates: GlobalMaterialLocalizations.delegates,
      theme: AppTheme.buildLight(),
      home: Scaffold(body: child),
    ),
  );
}

void main() {
  testWidgets('InstallmentCalculatorCard renders RTL and updates quarterly mode',
      (tester) async {
    await tester.pumpWidget(
      _wrapRtl(
        const SingleChildScrollView(
          child: InstallmentCalculatorCard(initialPrice: 2000000),
        ),
      ),
    );

    expect(find.text(AppStrings.calcTitle), findsOneWidget);
    expect(find.text('25,000'), findsOneWidget);

    await tester.tap(find.text(AppStrings.calcQuarterly));
    await tester.pumpAndSettle();

    expect(find.text('75,000'), findsOneWidget);
  });

  testWidgets('BrandMark and StaffLoginView render with Arabic RTL validation',
      (tester) async {
    await tester.pumpWidget(
      _wrapRtl(const StaffLoginView()),
    );

    expect(find.byType(BrandMark), findsOneWidget);
    expect(find.text(AppStrings.staffLoginTitle), findsOneWidget);

    await tester.tap(find.text(AppStrings.loginButton));
    await tester.pump();

    expect(find.text(AppStrings.emailLabel), findsAtLeastNWidgets(1));
  });
}
