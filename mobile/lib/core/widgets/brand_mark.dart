import 'package:flutter_svg/flutter_svg.dart';
import 'package:material_ui/material_ui.dart';

class BrandMark extends StatelessWidget {
  const BrandMark({
    super.key,
    this.size = 36,
    this.foregroundColor = Colors.white,
  });

  final double size;
  final Color foregroundColor;

  @override
  Widget build(BuildContext context) {
    final hex = foregroundColor.toARGB32().toRadixString(16).padLeft(8, '0').substring(2);
    final svg = '''
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" fill="none">
  <rect width="40" height="40" rx="10" fill="#$hex" fill-opacity="0.12" />
  <path d="M9 30V14.5L17 9.5V30" stroke="#$hex" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
  <path d="M20 30V7L31 13V30" stroke="#$hex" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
  <path d="M6.5 30H33.5" stroke="#A67C46" stroke-width="2.2" stroke-linecap="round" />
  <path d="M24.5 16.5H27M24.5 21H27" stroke="#A67C46" stroke-width="2" stroke-linecap="round" />
</svg>
''';

    return SvgPicture.string(
      svg,
      width: size,
      height: size,
    );
  }
}
