import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../../core/config/app_config.dart';
import '../../core/l10n/app_strings.dart';
import '../../core/theme/app_tokens.dart';
import '../listings/listing_detail_screen.dart';

class MapExploreScreen extends StatefulWidget {
  const MapExploreScreen({
    super.key,
    this.focusCode,
    this.mini = false,
    this.initialOffer = 'all',
  });

  final String? focusCode;
  final bool mini;
  final String initialOffer;

  @override
  State<MapExploreScreen> createState() => _MapExploreScreenState();
}

class _MapExploreScreenState extends State<MapExploreScreen> {
  WebViewController? _controller;
  bool _loading = true;
  bool _hasError = false;
  bool _initialized = false;

  Uri _buildMapUri({required bool canPop}) {
    final base = Uri.parse('${AppConfig.originBaseUrl}/map');
    return base.replace(
      queryParameters: {
        'embed': '1',
        if (canPop) 'can_pop': '1',
        if (widget.mini) 'mini': '1',
        if (widget.focusCode != null && widget.focusCode!.isNotEmpty)
          'focus': widget.focusCode!,
        if (widget.initialOffer != 'all') 'offer': widget.initialOffer,
      },
    );
  }

  bool get _supportsWebView {
    if (kIsWeb) return false;
    return defaultTargetPlatform == TargetPlatform.android ||
        defaultTargetPlatform == TargetPlatform.iOS;
  }

  void _reloadMap() {
    setState(() {
      _hasError = false;
      _loading = true;
    });
    _controller?.loadRequest(
      _buildMapUri(canPop: Navigator.of(context).canPop()),
    );
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_initialized) return;
    _initialized = true;

    if (_supportsWebView) {
      final canPop = Navigator.of(context).canPop();
      final controller = WebViewController()
        ..setJavaScriptMode(JavaScriptMode.unrestricted)
        ..setBackgroundColor(AppTokens.canvas)
        ..addJavaScriptChannel(
          'DaraMapChannel',
          onMessageReceived: (JavaScriptMessage msg) {
            try {
              final decoded = jsonDecode(msg.message);
              if (decoded is Map<String, dynamic> &&
                  decoded['type'] == 'open_listing') {
                final code = decoded['code']?.toString() ?? '';
                final offerType = decoded['offer_type']?.toString();
                if (code.isNotEmpty && mounted) {
                  HapticFeedback.selectionClick();
                  Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) => ListingDetailScreen(
                        code: code,
                        offerType: offerType,
                      ),
                    ),
                  );
                }
              }
            } catch (_) {
              // Ignore malformed messages from external frames.
            }
          },
        )
        ..setNavigationDelegate(
          NavigationDelegate(
            onPageStarted: (_) {
              if (mounted) {
                setState(() => _hasError = false);
              }
            },
            onPageFinished: (_) {
              if (mounted) {
                setState(() => _loading = false);
              }
            },
            onWebResourceError: (WebResourceError error) {
              if ((error.isForMainFrame ?? true) && mounted) {
                setState(() {
                  _loading = false;
                  _hasError = true;
                });
              }
            },
          ),
        )
        ..loadRequest(_buildMapUri(canPop: canPop));
      _controller = controller;
    } else {
      _loading = false;
    }
  }

  @override
  Widget build(BuildContext context) {
    final mapBody = !_supportsWebView || _controller == null
        ? Container(
            color: AppTokens.obsidian,
            padding: const EdgeInsets.all(20),
            child: Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(
                    Icons.map_outlined,
                    size: 44,
                    color: AppTokens.brass,
                  ),
                  const SizedBox(height: 10),
                  Text(
                    AppStrings.mapScreenTitle,
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                          color: Colors.white,
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    _buildMapUri(canPop: Navigator.of(context).canPop())
                        .toString(),
                    textDirection: TextDirection.ltr,
                    style: AppTokens.monoStyle(
                      color: Colors.white70,
                      fontSize: 11,
                    ),
                  ),
                ],
              ),
            ),
          )
        : Stack(
            children: [
              WebViewWidget(controller: _controller!),
              if (_loading)
                const Center(
                  child: CircularProgressIndicator(color: AppTokens.brass),
                ),
              if (_hasError)
                Container(
                  color: AppTokens.obsidian.withValues(alpha: 0.92),
                  padding: const EdgeInsets.all(24),
                  child: Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(
                          Icons.wifi_off_rounded,
                          size: 42,
                          color: AppTokens.brass,
                        ),
                        const SizedBox(height: 12),
                        const Text(
                          AppStrings.mapLoadError,
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                          ),
                          textAlign: TextAlign.center,
                        ),
                        const SizedBox(height: 14),
                        FilledButton.icon(
                          onPressed: _reloadMap,
                          style: FilledButton.styleFrom(
                            backgroundColor: AppTokens.brass,
                            foregroundColor: AppTokens.obsidian,
                          ),
                          icon: const Icon(Icons.refresh_rounded),
                          label: const Text(AppStrings.retry),
                        ),
                      ],
                    ),
                  ),
                ),
            ],
          );

    if (widget.mini) {
      return mapBody;
    }

    final canPop = Navigator.of(context).canPop();

    return Scaffold(
      backgroundColor: AppTokens.obsidian,
      body: SafeArea(
        child: Stack(
          children: [
            Positioned.fill(child: mapBody),
            PositionedDirectional(
              top: 10,
              end: 10,
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (_controller != null)
                    Material(
                      color: AppTokens.obsidian.withValues(alpha: 0.86),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: BorderSide(
                          color: Colors.white.withValues(alpha: 0.16),
                        ),
                      ),
                      child: InkWell(
                        borderRadius: BorderRadius.circular(12),
                        onTap: () {
                          HapticFeedback.selectionClick();
                          _reloadMap();
                        },
                        child: const SizedBox(
                          width: 40,
                          height: 40,
                          child: Icon(
                            Icons.refresh_rounded,
                            color: Colors.white,
                            size: 20,
                          ),
                        ),
                      ),
                    ),
                  if (canPop) ...[
                    const SizedBox(width: 8),
                    Material(
                      color: AppTokens.obsidian.withValues(alpha: 0.86),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: BorderSide(
                          color: Colors.white.withValues(alpha: 0.16),
                        ),
                      ),
                      child: InkWell(
                        borderRadius: BorderRadius.circular(12),
                        onTap: () => Navigator.of(context).pop(),
                        child: const SizedBox(
                          width: 40,
                          height: 40,
                          child: Icon(
                            Icons.arrow_forward_rounded,
                            color: Colors.white,
                            size: 20,
                          ),
                        ),
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
