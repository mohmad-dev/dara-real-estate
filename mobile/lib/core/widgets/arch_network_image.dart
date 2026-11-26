import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/foundation.dart';
import 'package:material_ui/material_ui.dart';

import '../theme/app_tokens.dart';

class ArchNetworkImage extends StatelessWidget {
  const ArchNetworkImage({
    super.key,
    required this.url,
    this.fit = BoxFit.cover,
    this.fallbackLabel,
  });

  final String? url;
  final BoxFit fit;
  final String? fallbackLabel;

  @override
  Widget build(BuildContext context) {
    if (url == null || url!.trim().isEmpty) {
      return _Placeholder(label: fallbackLabel);
    }

    if (kIsWeb) {
      return Image.network(
        url!,
        fit: fit,
        loadingBuilder: (context, child, progress) {
          if (progress == null) {
            return child;
          }
          return const _LoadingBox();
        },
        errorBuilder: (context, error, stackTrace) {
          return _Placeholder(label: fallbackLabel);
        },
      );
    }

    return CachedNetworkImage(
      imageUrl: url!,
      fit: fit,
      placeholder: (context, url) => const _LoadingBox(),
      errorWidget: (context, url, error) => _Placeholder(label: fallbackLabel),
    );
  }
}

class _LoadingBox extends StatelessWidget {
  const _LoadingBox();

  @override
  Widget build(BuildContext context) {
    return Container(
      color: AppTokens.recess,
      alignment: Alignment.center,
      child: const SizedBox(
        width: 22,
        height: 22,
        child: CircularProgressIndicator(
          strokeWidth: 2,
          color: AppTokens.emerald,
        ),
      ),
    );
  }
}

class _Placeholder extends StatelessWidget {
  const _Placeholder({this.label});

  final String? label;

  @override
  Widget build(BuildContext context) {
    return Container(
      color: AppTokens.recess,
      alignment: Alignment.center,
      padding: const EdgeInsets.all(12),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(
            Icons.apartment_rounded,
            size: 32,
            color: AppTokens.subtleInk,
          ),
          if (label != null && label!.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(
              label!,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: AppTokens.mutedInk,
                  ),
            ),
          ],
        ],
      ),
    );
  }
}
