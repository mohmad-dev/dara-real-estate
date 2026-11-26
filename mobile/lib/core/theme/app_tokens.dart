import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

class AppTokens {
  const AppTokens._();

  // Brand Palette (Synced with docs/BRAND_GUIDELINES.md)
  static const Color canvas = Color(0xFFF7F5F0);
  static const Color surface = Color(0xFFFFFFFF);
  static const Color recess = Color(0xFFEFECE5);
  static const Color obsidian = Color(0xFF0E1111);
  static const Color slate = Color(0xFF171C1B);
  static const Color hairline = Color(0xFFE4DFD5);
  static const Color emerald = Color(0xFF0D4A3E);
  static const Color emeraldDark = Color(0xFF09362D);
  static const Color brass = Color(0xFFA67C46);
  static const Color brassDark = Color(0xFF8A622F);
  static const Color danger = Color(0xFF9F1239);
  static const Color mutedInk = Color(0xFF57534E);
  static const Color subtleInk = Color(0xFF78716C);

  static const double radiusCard = 16;
  static const double radiusControl = 12;
  static const double radiusChip = 10;
  static const double minTouchHeight = 48;

  static const Curve motionCurve = Cubic(0.22, 1, 0.36, 1);
  static const Duration motionFast = Duration(milliseconds: 280);
  static const Duration motionMedium = Duration(milliseconds: 450);

  static TextStyle monoStyle({
    double fontSize = 14,
    FontWeight fontWeight = FontWeight.w500,
    Color color = obsidian,
    double? height,
  }) {
    return GoogleFonts.geistMono(
      fontSize: fontSize,
      fontWeight: fontWeight,
      color: color,
      height: height,
    );
  }
}
