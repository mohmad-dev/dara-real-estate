import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

import 'app_tokens.dart';

class AppTheme {
  const AppTheme._();

  static ThemeData buildLight() {
    const colorScheme = ColorScheme(
      brightness: Brightness.light,
      primary: AppTokens.emerald,
      onPrimary: Colors.white,
      primaryContainer: Color(0xFFD6EAE4),
      onPrimaryContainer: AppTokens.emeraldDark,
      secondary: AppTokens.brass,
      onSecondary: Colors.white,
      secondaryContainer: AppTokens.recess,
      onSecondaryContainer: AppTokens.brassDark,
      error: AppTokens.danger,
      onError: Colors.white,
      surface: AppTokens.surface,
      onSurface: AppTokens.obsidian,
      onSurfaceVariant: AppTokens.mutedInk,
      outline: AppTokens.hairline,
      outlineVariant: AppTokens.recess,
      surfaceContainerLowest: Colors.white,
      surfaceContainerLow: AppTokens.canvas,
      surfaceContainer: AppTokens.recess,
      surfaceContainerHigh: Color(0xFFE7E2D8),
      surfaceContainerHighest: Color(0xFFDDD6C9),
    );

    final baseTextTheme = GoogleFonts.ibmPlexSansArabicTextTheme(
      ThemeData.light().textTheme,
    ).apply(
      bodyColor: AppTokens.obsidian,
      displayColor: AppTokens.obsidian,
    );

    return ThemeData(
      useMaterial3: true,
      colorScheme: colorScheme,
      scaffoldBackgroundColor: AppTokens.canvas,
      textTheme: baseTextTheme,
      appBarTheme: AppBarTheme(
        backgroundColor: AppTokens.surface,
        foregroundColor: AppTokens.obsidian,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        titleTextStyle: baseTextTheme.titleMedium?.copyWith(
          fontWeight: FontWeight.w600,
          color: AppTokens.obsidian,
        ),
        shape: const Border(
          bottom: BorderSide(color: AppTokens.hairline, width: 1),
        ),
      ),
      cardTheme: CardThemeData(
        color: AppTokens.surface,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTokens.radiusCard),
          side: const BorderSide(color: AppTokens.hairline, width: 1),
        ),
      ),
      dividerTheme: const DividerThemeData(
        color: AppTokens.hairline,
        thickness: 1,
        space: 1,
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: AppTokens.emerald,
          foregroundColor: Colors.white,
          minimumSize: const Size(0, AppTokens.minTouchHeight),
          padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 12),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(AppTokens.radiusControl),
          ),
          textStyle: baseTextTheme.labelLarge?.copyWith(
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: AppTokens.obsidian,
          minimumSize: const Size(0, AppTokens.minTouchHeight),
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          side: const BorderSide(color: AppTokens.hairline, width: 1),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(AppTokens.radiusControl),
          ),
          textStyle: baseTextTheme.labelLarge?.copyWith(
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: AppTokens.surface,
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppTokens.radiusControl),
          borderSide: const BorderSide(color: AppTokens.hairline),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppTokens.radiusControl),
          borderSide: const BorderSide(color: AppTokens.hairline),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppTokens.radiusControl),
          borderSide: const BorderSide(color: AppTokens.emerald, width: 1.5),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppTokens.radiusControl),
          borderSide: const BorderSide(color: AppTokens.danger),
        ),
        labelStyle: baseTextTheme.bodyMedium?.copyWith(
          color: AppTokens.mutedInk,
        ),
        hintStyle: baseTextTheme.bodyMedium?.copyWith(
          color: AppTokens.subtleInk,
        ),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: AppTokens.surface,
        indicatorColor: AppTokens.emerald.withValues(alpha: 0.12),
        iconTheme: WidgetStateProperty.resolveWith((states) {
          if (states.contains(WidgetState.selected)) {
            return const IconThemeData(color: AppTokens.emerald);
          }
          return const IconThemeData(color: AppTokens.mutedInk);
        }),
        labelTextStyle: WidgetStateProperty.resolveWith((states) {
          final isSelected = states.contains(WidgetState.selected);
          return baseTextTheme.labelSmall?.copyWith(
            fontWeight: isSelected ? FontWeight.w600 : FontWeight.w500,
            color: isSelected ? AppTokens.emerald : AppTokens.mutedInk,
          );
        }),
      ),
    );
  }
}
