import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/l10n/app_strings.dart';
import '../../core/network/api_exception.dart';
import '../../core/theme/app_tokens.dart';
import '../../core/utils/installment_math.dart';
import '../../core/widgets/arch_network_image.dart';
import '../../core/widgets/installment_calculator_card.dart';
import '../../core/widgets/listing_card.dart';
import '../../data/models/listing_models.dart';
import '../../state/app_providers.dart';
import '../map/map_explore_screen.dart';

class ListingDetailScreen extends ConsumerStatefulWidget {
  const ListingDetailScreen({
    super.key,
    required this.code,
    this.offerType,
  });

  final String code;
  final String? offerType;

  @override
  ConsumerState<ListingDetailScreen> createState() =>
      _ListingDetailScreenState();
}

class _ListingDetailScreenState extends ConsumerState<ListingDetailScreen> {
  late Future<ListingDetailResponse> _detailFuture;
  int _photoIndex = 0;

  @override
  void initState() {
    super.initState();
    _detailFuture = _load();
  }

  Future<ListingDetailResponse> _load() {
    return ref.read(publicRepositoryProvider).fetchListingDetail(
          widget.code,
          offerType: widget.offerType,
        );
  }

  Future<void> _openWhatsApp(ListingSummary listing) async {
    final config = ref.read(bootstrapProvider).asData?.value.config;
    final phone =
        (config?.whatsappNumber ?? '201000000000').replaceAll(RegExp(r'\D+'), '');
    final msg =
        'مرحباً، أستفسر عن العقار كود ${listing.property.code} (${listing.property.titleAr}) المعروض بسعر ${formatEgpString(listing.askingPrice)} ج.م';
    final uri = Uri.parse('https://wa.me/$phone?text=${Uri.encodeComponent(msg)}');
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  void _openLightbox(List<MediaVariant> gallery, int initialIndex) {
    if (gallery.isEmpty) return;
    final controller = PageController(initialPage: initialIndex);
    showDialog<void>(
      context: context,
      builder: (ctx) => Dialog.fullscreen(
        backgroundColor: AppTokens.obsidian,
        child: Stack(
          children: [
            PageView.builder(
              controller: controller,
              itemCount: gallery.length,
              itemBuilder: (context, index) => InteractiveViewer(
                child: Center(
                  child: ArchNetworkImage(
                    url: gallery[index].gallery,
                    fit: BoxFit.contain,
                  ),
                ),
              ),
            ),
            Positioned(
              top: 16,
              left: 16,
              child: SafeArea(
                child: IconButton.filled(
                  onPressed: () => Navigator.pop(ctx),
                  style: IconButton.styleFrom(backgroundColor: Colors.white12),
                  icon: const Icon(Icons.close, color: Colors.white),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _openViewingSheet(ListingSummary listing) async {
    final formKey = GlobalKey<FormState>();
    final nameCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final dateCtrl = TextEditingController();
    final msgCtrl = TextEditingController();
    var channel = 'phone';
    var contactConsent = false;
    var marketingConsent = false;
    var submitting = false;
    String? serverError;

    final successMessage = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppTokens.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          return Padding(
            padding: EdgeInsets.fromLTRB(
              16,
              16,
              16,
              MediaQuery.of(ctx).viewInsets.bottom + 16,
            ),
            child: SingleChildScrollView(
              child: Form(
                key: formKey,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text(
                      AppStrings.viewingSheetTitle,
                      style: Theme.of(ctx).textTheme.titleMedium?.copyWith(
                            fontWeight: FontWeight.w700,
                          ),
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: nameCtrl,
                      decoration: const InputDecoration(
                        labelText: AppStrings.fullNameLabel,
                      ),
                      validator: (v) => (v == null || v.trim().length < 3)
                          ? AppStrings.fullNameLabel
                          : null,
                    ),
                    const SizedBox(height: 10),
                    TextFormField(
                      controller: phoneCtrl,
                      keyboardType: TextInputType.phone,
                      decoration: const InputDecoration(
                        labelText: AppStrings.phoneLabel,
                      ),
                      validator: (v) => (v == null || v.trim().length < 8)
                          ? AppStrings.phoneLabel
                          : null,
                    ),
                    const SizedBox(height: 10),
                    TextFormField(
                      controller: dateCtrl,
                      decoration: const InputDecoration(
                        labelText: AppStrings.preferredDateLabel,
                      ),
                    ),
                    const SizedBox(height: 10),
                    DropdownButtonFormField<String>(
                      initialValue: channel,
                      decoration: const InputDecoration(
                        labelText: AppStrings.preferredChannelLabel,
                      ),
                      items: const [
                        DropdownMenuItem(value: 'phone', child: Text('اتصال هاتفي')),
                        DropdownMenuItem(value: 'whatsapp', child: Text('واتساب')),
                      ],
                      onChanged: (v) => setSheetState(() => channel = v ?? 'phone'),
                    ),
                    const SizedBox(height: 10),
                    TextFormField(
                      controller: msgCtrl,
                      maxLines: 2,
                      decoration: const InputDecoration(
                        labelText: AppStrings.messageLabel,
                      ),
                    ),
                    const SizedBox(height: 8),
                    CheckboxListTile(
                      value: contactConsent,
                      contentPadding: EdgeInsets.zero,
                      controlAffinity: ListTileControlAffinity.leading,
                      title: const Text(
                        AppStrings.contactConsentLabel,
                        style: TextStyle(fontSize: 13),
                      ),
                      onChanged: (v) =>
                          setSheetState(() => contactConsent = v ?? false),
                    ),
                    CheckboxListTile(
                      value: marketingConsent,
                      contentPadding: EdgeInsets.zero,
                      controlAffinity: ListTileControlAffinity.leading,
                      title: const Text(
                        AppStrings.marketingConsentLabel,
                        style: TextStyle(fontSize: 13),
                      ),
                      onChanged: (v) =>
                          setSheetState(() => marketingConsent = v ?? false),
                    ),
                    if (serverError != null) ...[
                      const SizedBox(height: 6),
                      Text(
                        serverError!,
                        style: const TextStyle(color: AppTokens.danger),
                      ),
                    ],
                    const SizedBox(height: 12),
                    FilledButton(
                      onPressed: submitting
                          ? null
                          : () async {
                              if (!formKey.currentState!.validate()) return;
                              if (!contactConsent) {
                                setSheetState(
                                  () => serverError = AppStrings.consentRequiredError,
                                );
                                return;
                              }
                              setSheetState(() {
                                submitting = true;
                                serverError = null;
                              });
                              try {
                                final msg = await ref
                                    .read(publicRepositoryProvider)
                                    .requestViewing(
                                      code: listing.property.code,
                                      offerType: listing.offerType,
                                      customerName: nameCtrl.text.trim(),
                                      customerPhone: phoneCtrl.text.trim(),
                                      preferredDate: dateCtrl.text.trim(),
                                      preferredContactChannel: channel,
                                      message: msgCtrl.text.trim(),
                                      contactConsentGranted: true,
                                      marketingConsentGranted: marketingConsent,
                                    );
                                if (ctx.mounted) Navigator.pop(ctx, msg);
                              } on ApiException catch (e) {
                                setSheetState(() {
                                  submitting = false;
                                  serverError = e.message;
                                });
                              }
                            },
                      child: submitting
                          ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: Colors.white,
                              ),
                            )
                          : const Text(AppStrings.submit),
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );

    if (successMessage != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          backgroundColor: AppTokens.emerald,
          content: Text(successMessage),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final saved = ref.watch(savedListingsProvider);

    return FutureBuilder<ListingDetailResponse>(
      future: _detailFuture,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return Scaffold(
            appBar: AppBar(title: Text(widget.code)),
            body: const Center(
              child: CircularProgressIndicator(color: AppTokens.emerald),
            ),
          );
        }

        if (snapshot.hasError || !snapshot.hasData) {
          return Scaffold(
            appBar: AppBar(title: Text(widget.code)),
            body: Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(snapshot.error?.toString() ?? AppStrings.genericError),
                    const SizedBox(height: 12),
                    FilledButton(
                      onPressed: () => setState(() => _detailFuture = _load()),
                      child: const Text(AppStrings.retry),
                    ),
                  ],
                ),
              ),
            ),
          );
        }

        final resp = snapshot.data!;
        final detail = resp.detail;
        final listing = detail.summary;
        final property = listing.property;
        final gallery = detail.gallery;
        final isFav = saved.isFavorite(property.code);

        return Scaffold(
          appBar: AppBar(
            title: Text(
              property.code,
              style: AppTokens.monoStyle(fontWeight: FontWeight.w600),
            ),
            actions: [
              IconButton(
                onPressed: () {
                  HapticFeedback.selectionClick();
                  ref
                      .read(savedListingsProvider.notifier)
                      .toggleFavorite(property.code);
                },
                icon: Icon(
                  isFav
                      ? Icons.favorite_rounded
                      : Icons.favorite_border_rounded,
                  color: isFav ? AppTokens.brass : AppTokens.obsidian,
                ),
              ),
            ],
          ),
          bottomNavigationBar: SafeArea(
            child: Container(
              decoration: const BoxDecoration(
                color: AppTokens.surface,
                border: Border(top: BorderSide(color: AppTokens.hairline)),
              ),
              padding: const EdgeInsets.all(12),
              child: Row(
                children: [
                  OutlinedButton.icon(
                    onPressed: () => _openWhatsApp(listing),
                    icon: const Icon(Icons.chat_outlined, size: 18),
                    label: const Text(AppStrings.whatsappCta),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: FilledButton.icon(
                      onPressed: property.canRequestViewing
                          ? () => _openViewingSheet(listing)
                          : null,
                      icon: const Icon(Icons.calendar_today_outlined, size: 18),
                      label: Text(
                        property.isReserved
                            ? AppStrings.badgeReserved
                            : AppStrings.bookViewingCta,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          body: ListView(
            padding: const EdgeInsets.only(bottom: 24),
            children: [
              // Gallery Carousel
              SizedBox(
                height: 270,
                child: gallery.isEmpty
                    ? ArchNetworkImage(
                        url: null,
                        fallbackLabel: property.categoryLabel,
                      )
                    : Stack(
                        children: [
                          PageView.builder(
                            itemCount: gallery.length,
                            onPageChanged: (idx) =>
                                setState(() => _photoIndex = idx),
                            itemBuilder: (ctx, idx) => GestureDetector(
                              onTap: () => _openLightbox(gallery, idx),
                              child: ArchNetworkImage(url: gallery[idx].gallery),
                            ),
                          ),
                          Positioned(
                            bottom: 12,
                            left: 12,
                            child: Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 5,
                              ),
                              decoration: BoxDecoration(
                                color: AppTokens.obsidian.withValues(alpha: 0.8),
                                borderRadius: BorderRadius.circular(10),
                              ),
                              child: Text(
                                '${_photoIndex + 1} / ${gallery.length}',
                                style: AppTokens.monoStyle(
                                  fontSize: 12,
                                  color: Colors.white,
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),
              ),

              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Wrap(
                      spacing: 8,
                      runSpacing: 6,
                      children: [
                        Chip(
                          label: Text(listing.offerTypeLabel),
                          backgroundColor: AppTokens.obsidian,
                          labelStyle: const TextStyle(color: Colors.white),
                        ),
                        if (property.lastVerifiedAt != null)
                          Chip(
                            avatar: const Icon(
                              Icons.verified_outlined,
                              size: 16,
                              color: AppTokens.emerald,
                            ),
                            label: const Text(AppStrings.verifiedLabel),
                            backgroundColor:
                                AppTokens.emerald.withValues(alpha: 0.1),
                          ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    Text(
                      property.titleAr,
                      style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                            fontWeight: FontWeight.w700,
                          ),
                    ),
                    const SizedBox(height: 6),
                    Row(
                      children: [
                        const Icon(
                          Icons.location_on_outlined,
                          size: 16,
                          color: AppTokens.brassDark,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          property.location.nameAr,
                          style:
                              Theme.of(context).textTheme.bodyMedium?.copyWith(
                                    color: AppTokens.brassDark,
                                    fontWeight: FontWeight.w600,
                                  ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),
                    Text(
                      '${formatEgpString(listing.askingPrice)} ${AppStrings.egp}',
                      style: AppTokens.monoStyle(
                        fontSize: 28,
                        fontWeight: FontWeight.w700,
                        color: AppTokens.emerald,
                      ),
                    ),
                    if (listing.pricePerSqm != null)
                      Text(
                        '${formatEgpString(listing.pricePerSqm)} ${AppStrings.pricePerSqmSuffix}',
                        style: AppTokens.monoStyle(
                          fontSize: 13,
                          color: AppTokens.subtleInk,
                        ),
                      ),

                    if (property.isReserved) ...[
                      const SizedBox(height: 16),
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: AppTokens.danger.withValues(alpha: 0.08),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: AppTokens.danger.withValues(alpha: 0.35),
                          ),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              AppStrings.reservedBannerTitle,
                              style: Theme.of(context)
                                  .textTheme
                                  .titleSmall
                                  ?.copyWith(
                                    color: AppTokens.danger,
                                    fontWeight: FontWeight.w700,
                                  ),
                            ),
                            const SizedBox(height: 4),
                            const Text(AppStrings.reservedBannerBody),
                          ],
                        ),
                      ),
                    ],

                    if (detail.tenancyDisclosureSummary != null &&
                        detail.tenancyDisclosureSummary!.isNotEmpty) ...[
                      const SizedBox(height: 16),
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: AppTokens.recess,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: AppTokens.brass),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              AppStrings.tenancyTitle,
                              style: Theme.of(context)
                                  .textTheme
                                  .titleSmall
                                  ?.copyWith(
                                    color: AppTokens.brassDark,
                                    fontWeight: FontWeight.w700,
                                  ),
                            ),
                            const SizedBox(height: 6),
                            Text(detail.tenancyDisclosureSummary!),
                            if (detail.leaseEndDate != null)
                              Text(
                                '${AppStrings.leaseEndLabel}: ${detail.leaseEndDate}',
                              ),
                            if (detail.tenantVacatesOnSale != null)
                              Text(
                                '${AppStrings.vacatesOnSaleLabel}: ${detail.tenantVacatesOnSale! ? AppStrings.yes : AppStrings.no}',
                              ),
                          ],
                        ),
                      ),
                    ],

                    const SizedBox(height: 18),
                    Text(
                      AppStrings.specsTitle,
                      style: Theme.of(context).textTheme.titleMedium?.copyWith(
                            fontWeight: FontWeight.w700,
                          ),
                    ),
                    const SizedBox(height: 10),
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(14),
                        child: Column(
                          children: [
                            _SpecRow(
                              label: AppStrings.categoryLabel,
                              value: property.categoryLabel,
                            ),
                            _SpecRow(
                              label: AppStrings.areaLabel,
                              value:
                                  '${formatEgpString(property.areaSqm)} ${AppStrings.sqm}',
                            ),
                            _SpecRow(
                              label: AppStrings.finishingLabel,
                              value: property.finishingStatusLabel,
                            ),
                            if (property.roomsCount != null)
                              _SpecRow(
                                label: AppStrings.roomsLabel,
                                value: '${property.roomsCount}',
                              ),
                            if (property.bathroomsCount != null)
                              _SpecRow(
                                label: AppStrings.bathroomsLabel,
                                value: '${property.bathroomsCount}',
                              ),
                            if (property.floorNumber != null)
                              _SpecRow(
                                label: AppStrings.floorLabel,
                                value: '${property.floorNumber}',
                              ),
                            if (property.project != null)
                              _SpecRow(
                                label: AppStrings.projectLabel,
                                value: property.project!.nameAr,
                              ),
                            if (listing.cashPrice != null)
                              _SpecRow(
                                label: AppStrings.cashPriceLabel,
                                value:
                                    '${formatEgpString(listing.cashPrice)} ${AppStrings.egp}',
                              ),
                          ],
                        ),
                      ),
                    ),

                    const SizedBox(height: 18),
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            AppStrings.propertyMapTitle,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: Theme.of(context).textTheme.titleMedium?.copyWith(
                                  fontWeight: FontWeight.w700,
                                ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        TextButton.icon(
                          style: TextButton.styleFrom(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 4,
                            ),
                            visualDensity: VisualDensity.compact,
                            tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                          ),
                          onPressed: () {
                            HapticFeedback.selectionClick();
                            Navigator.of(context).push(
                              MaterialPageRoute<void>(
                                builder: (_) =>
                                    MapExploreScreen(focusCode: property.code),
                              ),
                            );
                          },
                          icon: const Icon(Icons.open_in_new_rounded, size: 15),
                          label: const Text(AppStrings.openFullMapCta),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    ClipRRect(
                      borderRadius: BorderRadius.circular(16),
                      child: SizedBox(
                        height: 220,
                        child: MapExploreScreen(
                          focusCode: property.code,
                          mini: true,
                        ),
                      ),
                    ),

                    if (detail.descriptionAr != null &&
                        detail.descriptionAr!.trim().isNotEmpty) ...[
                      const SizedBox(height: 18),
                      Text(
                        AppStrings.descriptionTitle,
                        style: Theme.of(context).textTheme.titleMedium?.copyWith(
                              fontWeight: FontWeight.w700,
                            ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        detail.descriptionAr!,
                        style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                              height: 1.6,
                              color: AppTokens.mutedInk,
                            ),
                      ),
                    ],

                    if (detail.installmentPlans.isNotEmpty) ...[
                      const SizedBox(height: 18),
                      Text(
                        AppStrings.installmentPlansTitle,
                        style: Theme.of(context).textTheme.titleMedium?.copyWith(
                              fontWeight: FontWeight.w700,
                            ),
                      ),
                      const SizedBox(height: 10),
                      ...detail.installmentPlans.map(
                        (plan) => Padding(
                          padding: const EdgeInsets.only(bottom: 10),
                          child: Card(
                            child: Padding(
                              padding: const EdgeInsets.all(14),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    mainAxisAlignment:
                                        MainAxisAlignment.spaceBetween,
                                    children: [
                                      Text(
                                        plan.planNameAr,
                                        style: Theme.of(context)
                                            .textTheme
                                            .titleSmall
                                            ?.copyWith(
                                              fontWeight: FontWeight.w700,
                                            ),
                                      ),
                                      if (plan.isPrimary)
                                        const Chip(
                                          label: Text(AppStrings.primaryPlanBadge),
                                        ),
                                    ],
                                  ),
                                  _SpecRow(
                                    label: AppStrings.downPaymentLabel,
                                    value:
                                        '${formatEgpString(plan.downPayment)} ${AppStrings.egp}',
                                  ),
                                  _SpecRow(
                                    label: AppStrings.installmentAmountLabel,
                                    value:
                                        '${formatEgpString(plan.installmentAmount)} ${AppStrings.egp} / ${plan.frequencyLabel}',
                                  ),
                                  _SpecRow(
                                    label: AppStrings.installmentsCountLabel,
                                    value: '${plan.installmentsCount}',
                                  ),
                                  if (plan.deliveryDate != null)
                                    _SpecRow(
                                      label: AppStrings.deliveryDateLabel,
                                      value: plan.deliveryDate!,
                                    ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      ),
                    ],

                    if (listing.isSale) ...[
                      const SizedBox(height: 16),
                      InstallmentCalculatorCard(
                        compact: true,
                        initialPrice:
                            double.tryParse(listing.askingPrice) ?? 2200000,
                      ),
                    ],

                    if (resp.similarListings.isNotEmpty) ...[
                      const SizedBox(height: 22),
                      Text(
                        AppStrings.similarTitle,
                        style: Theme.of(context).textTheme.titleMedium?.copyWith(
                              fontWeight: FontWeight.w700,
                            ),
                      ),
                      const SizedBox(height: 10),
                      ...resp.similarListings.map(
                        (s) => Padding(
                          padding: const EdgeInsets.only(bottom: 12),
                          child: ListingCard(
                            listing: s,
                            isFavorite: saved.isFavorite(s.property.code),
                            isCompared: saved.isCompared(s.property.code),
                            onTap: () => context.push(
                              '/listings/${s.property.code}?offer_type=${s.offerType}',
                            ),
                            onToggleFavorite: () => ref
                                .read(savedListingsProvider.notifier)
                                .toggleFavorite(s.property.code),
                            onToggleCompare: () => ref
                                .read(savedListingsProvider.notifier)
                                .toggleCompare(s.property.code),
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _SpecRow extends StatelessWidget {
  const _SpecRow({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                  color: AppTokens.mutedInk,
                ),
          ),
          Text(
            value,
            style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                  fontWeight: FontWeight.w600,
                ),
          ),
        ],
      ),
    );
  }
}
