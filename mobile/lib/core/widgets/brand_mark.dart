import 'package:material_ui/material_ui.dart';

class BrandMark extends StatelessWidget {
  const BrandMark({
    super.key,
    this.size = 42,
    this.foregroundColor = Colors.white,
    this.fullLockup = false,
  });

  final double size;
  final Color foregroundColor;
  final bool fullLockup;

  @override
  Widget build(BuildContext context) {
    final isLight = foregroundColor.computeLuminance() > 0.5;
    final assetPath = switch ((fullLockup, isLight)) {
      (true, true) => 'assets/images/dara-logo-full-light.png',
      (true, false) => 'assets/images/dara-logo-full.png',
      (false, true) => 'assets/images/dara-mark-light.png',
      (false, false) => 'assets/images/dara-mark.png',
    };

    return Image.asset(
      assetPath,
      height: size,
      fit: BoxFit.contain,
      filterQuality: FilterQuality.high,
    );
  }
}
