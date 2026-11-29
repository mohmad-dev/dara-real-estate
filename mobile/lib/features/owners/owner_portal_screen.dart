import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/l10n/app_strings.dart';
import '../../core/network/api_exception.dart';
import '../../core/theme/app_tokens.dart';
import '../../data/models/bootstrap_models.dart';
import '../../data/models/owner_models.dart';
import '../../state/app_providers.dart';

class OwnerPortalScreen extends ConsumerWidget {
  const OwnerPortalScreen({super.key});

  Future<void> _openCallbackSheet(BuildContext context, WidgetRef ref) async {
    final formKey = GlobalKey<FormState>();
    final nameCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final msgCtrl = TextEditingController();
    var channel = 'phone';
    var contactConsent = false;
    var marketingConsent = false;
    var submitting = false;
    String? err;

    final result = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppTokens.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setState) => Padding(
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
                    AppStrings.requestCallbackCta,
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
                  DropdownButtonFormField<String>(
                    initialValue: channel,
                    decoration: const InputDecoration(
                      labelText: AppStrings.preferredChannelLabel,
                    ),
                    items: const [
                      DropdownMenuItem(value: 'phone', child: Text('اتصال هاتفي')),
                      DropdownMenuItem(value: 'whatsapp', child: Text('واتساب')),
                    ],
                    onChanged: (v) => setState(() => channel = v ?? 'phone'),
                  ),
                  const SizedBox(height: 10),
                  TextFormField(
                    controller: msgCtrl,
                    maxLines: 2,
                    decoration: const InputDecoration(
                      labelText: AppStrings.messageLabel,
                    ),
                  ),
                  CheckboxListTile(
                    value: contactConsent,
                    contentPadding: EdgeInsets.zero,
                    controlAffinity: ListTileControlAffinity.leading,
                    title: const Text(
                      AppStrings.contactConsentLabel,
                      style: TextStyle(fontSize: 13),
                    ),
                    onChanged: (v) => setState(() => contactConsent = v ?? false),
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
                        setState(() => marketingConsent = v ?? false),
                  ),
                  if (err != null)
                    Text(err!, style: const TextStyle(color: AppTokens.danger)),
                  const SizedBox(height: 10),
                  FilledButton(
                    onPressed: submitting
                        ? null
                        : () async {
                            if (!formKey.currentState!.validate()) return;
                            if (!contactConsent) {
                              setState(() => err = AppStrings.consentRequiredError);
                              return;
                            }
                            setState(() {
                              submitting = true;
                              err = null;
                            });
                            try {
                              final msg = await ref
                                  .read(publicRepositoryProvider)
                                  .submitCallbackInquiry(
                                    customerName: nameCtrl.text.trim(),
                                    customerPhone: phoneCtrl.text.trim(),
                                    preferredContactChannel: channel,
                                    message: msgCtrl.text.trim(),
                                    contactConsentGranted: true,
                                    marketingConsentGranted: marketingConsent,
                                  );
                              if (ctx.mounted) Navigator.pop(ctx, msg);
                            } on ApiException catch (e) {
                              setState(() {
                                submitting = false;
                                err = e.message;
                              });
                            }
                          },
                    child: const Text(AppStrings.submit),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );

    if (result != null && context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(backgroundColor: AppTokens.emerald, content: Text(result)),
      );
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final bootstrap = ref.watch(bootstrapProvider).asData?.value;

    return DefaultTabController(
      length: 4,
      child: Scaffold(
        appBar: AppBar(
          title: const Text(AppStrings.ownerPortalTitle),
          actions: [
            TextButton.icon(
              onPressed: () => _openCallbackSheet(context, ref),
              icon: const Icon(Icons.phone_callback_outlined, size: 18),
              label: const Text(AppStrings.requestCallbackCta),
            ),
          ],
          bottom: const TabBar(
            isScrollable: true,
            labelColor: AppTokens.emerald,
            indicatorColor: AppTokens.emerald,
            tabs: [
              Tab(text: AppStrings.ownerDashboardTab),
              Tab(text: AppStrings.ownerSubmitTab),
              Tab(text: AppStrings.ownerChangeTab),
              Tab(text: AppStrings.ownerTrackTab),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            _OwnerDashboardTab(bootstrap: bootstrap),
            _SubmitPropertyTab(bootstrap: bootstrap),
            _SubmitChangeRequestTab(bootstrap: bootstrap),
            const _TrackRequestTab(),
          ],
        ),
      ),
    );
  }
}

class _SubmitPropertyTab extends ConsumerStatefulWidget {
  const _SubmitPropertyTab({this.bootstrap});

  final BootstrapData? bootstrap;

  @override
  ConsumerState<_SubmitPropertyTab> createState() => _SubmitPropertyTabState();
}

class _SubmitPropertyTabState extends ConsumerState<_SubmitPropertyTab> {
  final _formKey = GlobalKey<FormState>();
  final _nameCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _titleCtrl = TextEditingController();
  final _areaCtrl = TextEditingController();
  final _priceCtrl = TextEditingController();
  final _descCtrl = TextEditingController();

  String _ownerType = 'individual';
  int? _locationId;
  String _category = 'apartment';
  String _finishing = 'super_lux';
  String _offerType = 'sale';
  String _rentPeriod = 'monthly';
  bool _installments = false;
  bool _negotiable = false;
  bool _consent = false;
  bool _marketing = false;
  final List<XFile> _photos = [];
  bool _submitting = false;
  String? _error;
  OwnerSubmissionResult? _submitted;

  @override
  void dispose() {
    _nameCtrl.dispose();
    _phoneCtrl.dispose();
    _titleCtrl.dispose();
    _areaCtrl.dispose();
    _priceCtrl.dispose();
    _descCtrl.dispose();
    super.dispose();
  }

  Future<void> _pickPhotos() async {
    final picker = ImagePicker();
    final picked = await picker.pickMultiImage(
      maxWidth: 1600,
      maxHeight: 1600,
      imageQuality: 78,
    );
    if (!mounted || picked.isEmpty) return;
    setState(() {
      _photos
        ..clear()
        ..addAll(picked.take(6));
    });
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    if (_locationId == null) {
      setState(() => _error = AppStrings.filterLocation);
      return;
    }
    if (!_consent) {
      setState(() => _error = AppStrings.consentRequiredError);
      return;
    }

    setState(() {
      _submitting = true;
      _error = null;
    });

    try {
      final res = await ref.read(publicRepositoryProvider).submitOwnerProperty(
            ownerName: _nameCtrl.text.trim(),
            ownerPhone: _phoneCtrl.text.trim(),
            ownerType: _ownerType,
            locationId: _locationId!,
            category: _category,
            finishingStatus: _finishing,
            areaSqm: _areaCtrl.text.trim(),
            titleAr: _titleCtrl.text.trim(),
            descriptionAr: _descCtrl.text.trim(),
            offerType: _offerType,
            askingPrice: _priceCtrl.text.trim(),
            rentPeriod: _offerType == 'rent' ? _rentPeriod : null,
            acceptsInstallments: _offerType == 'sale' && _installments,
            isNegotiable: _negotiable,
            ownerConsentGranted: true,
            marketingConsentGranted: _marketing,
            photos: _photos,
          );
      if (!mounted) return;
      setState(() {
        _submitting = false;
        _submitted = res;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _submitting = false;
        _error = e.message;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final bootstrapAsync = ref.watch(bootstrapProvider);
    final locations = widget.bootstrap?.locations ?? const [];
    _locationId ??= locations.firstOrNull?.id;

    if (_submitted != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: Card(
            child: Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(
                    Icons.check_circle_outline_rounded,
                    size: 48,
                    color: AppTokens.emerald,
                  ),
                  const SizedBox(height: 12),
                  Text(
                    _submitted!.message,
                    textAlign: TextAlign.center,
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                  const SizedBox(height: 12),
                  SelectableText(
                    _submitted!.trackingCode,
                    style: AppTokens.monoStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.w700,
                      color: AppTokens.emerald,
                    ),
                  ),
                  if (_submitted!.propertyCode != null) ...[
                    const SizedBox(height: 4),
                    Text(
                      '${AppStrings.propertyCodeLabel}: ${_submitted!.propertyCode}',
                      style: AppTokens.monoStyle(color: AppTokens.mutedInk),
                    ),
                  ],
                  const SizedBox(height: 16),
                  FilledButton(
                    onPressed: () => setState(() => _submitted = null),
                    child: const Text(AppStrings.ownerSubmitTab),
                  ),
                ],
              ),
            ),
          ),
        ),
      );
    }

    return Form(
      key: _formKey,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          TextFormField(
            controller: _nameCtrl,
            decoration: const InputDecoration(labelText: AppStrings.ownerNameLabel),
            validator: (v) =>
                (v == null || v.trim().length < 3) ? AppStrings.ownerNameLabel : null,
          ),
          const SizedBox(height: 12),
          TextFormField(
            controller: _phoneCtrl,
            keyboardType: TextInputType.phone,
            decoration: const InputDecoration(labelText: AppStrings.phoneLabel),
            validator: (v) =>
                (v == null || v.trim().length < 8) ? AppStrings.phoneLabel : null,
          ),
          const SizedBox(height: 12),
          DropdownButtonFormField<String>(
            initialValue: _ownerType,
            isExpanded: true,
            decoration: const InputDecoration(labelText: AppStrings.ownerTypeLabel),
            items: (widget.bootstrap?.options.ownerTypes ??
                    const {'individual': 'مالك فردي', 'company': 'شركة'})
                .entries
                .map((e) => DropdownMenuItem(
                      value: e.key,
                      child: Text(
                        e.value,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ))
                .toList(),
            onChanged: (v) => setState(() => _ownerType = v ?? 'individual'),
          ),
          const SizedBox(height: 12),
          if (locations.isEmpty)
            Card(
              color: AppTokens.recess,
              child: ListTile(
                title: const Text('تعذر تحميل المناطق من الخادم'),
                trailing: TextButton.icon(
                  onPressed: () => ref.invalidate(bootstrapProvider),
                  icon: const Icon(Icons.refresh_rounded, size: 18),
                  label: const Text(AppStrings.retry),
                ),
              ),
            )
          else
            DropdownButtonFormField<int>(
              initialValue: _locationId,
              isExpanded: true,
              decoration: const InputDecoration(labelText: AppStrings.filterLocation),
              items: locations
                  .map((l) => DropdownMenuItem(
                        value: l.id,
                        child: Text(
                          l.nameAr,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ))
                  .toList(),
              onChanged: (v) => setState(() => _locationId = v),
            ),
          if (bootstrapAsync.isLoading)
            const Padding(
              padding: EdgeInsets.only(top: 6),
              child: LinearProgressIndicator(color: AppTokens.emerald),
            ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: DropdownButtonFormField<String>(
                  initialValue: _category,
                  isExpanded: true,
                  decoration: const InputDecoration(
                    labelText: AppStrings.categoryLabel,
                  ),
                  items: (widget.bootstrap?.options.categories ??
                          const {'apartment': 'شقة', 'villa': 'فيلا'})
                      .entries
                      .map((e) => DropdownMenuItem(
                            value: e.key,
                            child: Text(
                              e.value,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ))
                      .toList(),
                  onChanged: (v) => setState(() => _category = v ?? 'apartment'),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: DropdownButtonFormField<String>(
                  initialValue: _finishing,
                  isExpanded: true,
                  decoration: const InputDecoration(
                    labelText: AppStrings.finishingLabel,
                  ),
                  items: (widget.bootstrap?.options.finishingStatuses ??
                          const {'super_lux': 'سوبر لوكس'})
                      .entries
                      .map((e) => DropdownMenuItem(
                            value: e.key,
                            child: Text(
                              e.value,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ))
                      .toList(),
                  onChanged: (v) => setState(() => _finishing = v ?? 'super_lux'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          TextFormField(
            controller: _titleCtrl,
            decoration: const InputDecoration(labelText: AppStrings.unitTitleLabel),
            validator: (v) =>
                (v == null || v.trim().length < 5) ? AppStrings.unitTitleLabel : null,
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: TextFormField(
                  controller: _areaCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(labelText: AppStrings.areaLabel),
                  validator: (v) =>
                      (v == null || double.tryParse(v) == null) ? AppStrings.areaLabel : null,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: DropdownButtonFormField<String>(
                  initialValue: _offerType,
                  isExpanded: true,
                  decoration: const InputDecoration(
                    labelText: AppStrings.offerTypeLabel,
                  ),
                  items: const [
                    DropdownMenuItem(
                      value: 'sale',
                      child: Text(
                        'بيع',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    DropdownMenuItem(
                      value: 'rent',
                      child: Text(
                        'إيجار',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                  onChanged: (v) => setState(() => _offerType = v ?? 'sale'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          TextFormField(
            controller: _priceCtrl,
            keyboardType: TextInputType.number,
            decoration: const InputDecoration(labelText: AppStrings.askingPriceLabel),
            validator: (v) =>
                (v == null || double.tryParse(v) == null) ? AppStrings.askingPriceLabel : null,
          ),
          if (_offerType == 'rent') ...[
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: _rentPeriod,
              isExpanded: true,
              decoration: const InputDecoration(labelText: AppStrings.rentPeriodLabel),
              items: const [
                DropdownMenuItem(
                  value: 'monthly',
                  child: Text(
                    'شهري',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                DropdownMenuItem(
                  value: 'yearly',
                  child: Text(
                    'سنوي',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
              onChanged: (v) => setState(() => _rentPeriod = v ?? 'monthly'),
            ),
          ] else ...[
            SwitchListTile(
              value: _installments,
              contentPadding: EdgeInsets.zero,
              title: const Text(AppStrings.acceptsInstallmentsLabel),
              onChanged: (v) => setState(() => _installments = v),
            ),
          ],
          SwitchListTile(
            value: _negotiable,
            contentPadding: EdgeInsets.zero,
            title: const Text(AppStrings.negotiable),
            onChanged: (v) => setState(() => _negotiable = v),
          ),
          TextFormField(
            controller: _descCtrl,
            maxLines: 3,
            decoration: const InputDecoration(labelText: AppStrings.descriptionTitle),
          ),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: _pickPhotos,
            icon: const Icon(Icons.add_a_photo_outlined),
            label: Text(
              _photos.isEmpty
                  ? AppStrings.pickPhotosButton
                  : '${AppStrings.pickPhotosButton} (${_photos.length})',
            ),
          ),
          const SizedBox(height: 8),
          CheckboxListTile(
            value: _consent,
            contentPadding: EdgeInsets.zero,
            controlAffinity: ListTileControlAffinity.leading,
            title: const Text(
              AppStrings.ownerConsentLabel,
              style: TextStyle(fontSize: 13),
            ),
            onChanged: (v) => setState(() => _consent = v ?? false),
          ),
          CheckboxListTile(
            value: _marketing,
            contentPadding: EdgeInsets.zero,
            controlAffinity: ListTileControlAffinity.leading,
            title: const Text(
              AppStrings.marketingConsentLabel,
              style: TextStyle(fontSize: 13),
            ),
            onChanged: (v) => setState(() => _marketing = v ?? false),
          ),
          if (_error != null) ...[
            const SizedBox(height: 6),
            Text(_error!, style: const TextStyle(color: AppTokens.danger)),
          ],
          const SizedBox(height: 12),
          FilledButton(
            onPressed: _submitting ? null : _submit,
            child: _submitting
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
    );
  }
}

class _SubmitChangeRequestTab extends ConsumerStatefulWidget {
  const _SubmitChangeRequestTab({this.bootstrap});

  final BootstrapData? bootstrap;

  @override
  ConsumerState<_SubmitChangeRequestTab> createState() =>
      _SubmitChangeRequestTabState();
}

class _SubmitChangeRequestTabState extends ConsumerState<_SubmitChangeRequestTab> {
  final _formKey = GlobalKey<FormState>();
  final _phoneCtrl = TextEditingController();
  final _codeCtrl = TextEditingController();
  final _priceCtrl = TextEditingController();
  final _notesCtrl = TextEditingController();
  String _requestType = 'price_change';
  bool _submitting = false;
  String? _error;
  OwnerSubmissionResult? _submitted;

  @override
  void dispose() {
    _phoneCtrl.dispose();
    _codeCtrl.dispose();
    _priceCtrl.dispose();
    _notesCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      final res =
          await ref.read(publicRepositoryProvider).submitOwnerChangeRequest(
                ownerPhone: _phoneCtrl.text.trim(),
                propertyCode: _codeCtrl.text.trim(),
                requestType: _requestType,
                newAskingPrice: _priceCtrl.text.trim(),
                notes: _notesCtrl.text.trim(),
              );
      if (!mounted) return;
      setState(() {
        _submitting = false;
        _submitted = res;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _submitting = false;
        _error = e.message;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final types = widget.bootstrap?.options.ownerRequestTypes ??
        const {
          'price_change': 'تعديل السعر',
          'report_sold': 'الإبلاغ عن البيع',
          'report_rented': 'الإبلاغ عن التأجير',
          'update_details': 'تحديث البيانات',
          'remove_listing': 'إيقاف العرض',
        };

    return Form(
      key: _formKey,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          TextFormField(
            controller: _phoneCtrl,
            keyboardType: TextInputType.phone,
            decoration: const InputDecoration(labelText: AppStrings.phoneLabel),
            validator: (v) =>
                (v == null || v.trim().length < 8) ? AppStrings.phoneLabel : null,
          ),
          const SizedBox(height: 12),
          TextFormField(
            controller: _codeCtrl,
            decoration: const InputDecoration(labelText: AppStrings.propertyCodeLabel),
            validator: (v) =>
                (v == null || v.trim().length < 3) ? AppStrings.propertyCodeLabel : null,
          ),
          const SizedBox(height: 12),
          DropdownButtonFormField<String>(
            initialValue: _requestType,
            isExpanded: true,
            decoration: const InputDecoration(
              labelText: AppStrings.changeRequestTypeLabel,
            ),
            items: types.entries
                .map((e) => DropdownMenuItem(
                      value: e.key,
                      child: Text(
                        e.value,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ))
                .toList(),
            onChanged: (v) => setState(() => _requestType = v ?? 'price_change'),
          ),
          if (_requestType == 'price_change') ...[
            const SizedBox(height: 12),
            TextFormField(
              controller: _priceCtrl,
              keyboardType: TextInputType.number,
              decoration: const InputDecoration(labelText: AppStrings.newPriceLabel),
            ),
          ],
          const SizedBox(height: 12),
          TextFormField(
            controller: _notesCtrl,
            maxLines: 3,
            decoration: const InputDecoration(labelText: AppStrings.messageLabel),
          ),
          if (_error != null) ...[
            const SizedBox(height: 8),
            Text(_error!, style: const TextStyle(color: AppTokens.danger)),
          ],
          if (_submitted != null) ...[
            const SizedBox(height: 12),
            Card(
              color: AppTokens.recess,
              child: Padding(
                padding: const EdgeInsets.all(14),
                child: Text(
                  '${_submitted!.message} (${_submitted!.trackingCode})',
                  style: const TextStyle(fontWeight: FontWeight.w600),
                ),
              ),
            ),
          ],
          const SizedBox(height: 14),
          FilledButton(
            onPressed: _submitting ? null : _submit,
            child: const Text(AppStrings.submit),
          ),
        ],
      ),
    );
  }
}

class _TrackRequestTab extends ConsumerStatefulWidget {
  const _TrackRequestTab();

  @override
  ConsumerState<_TrackRequestTab> createState() => _TrackRequestTabState();
}

class _TrackRequestTabState extends ConsumerState<_TrackRequestTab> {
  final _codeCtrl = TextEditingController();
  bool _loading = false;
  String? _error;
  OwnerTrackResult? _result;

  @override
  void dispose() {
    _codeCtrl.dispose();
    super.dispose();
  }

  Future<void> _lookup() async {
    final code = _codeCtrl.text.trim();
    if (code.length < 5) return;
    setState(() {
      _loading = true;
      _error = null;
      _result = null;
    });
    try {
      final res =
          await ref.read(publicRepositoryProvider).trackOwnerRequest(code);
      if (!mounted) return;
      setState(() {
        _loading = false;
        _result = res;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = e.message;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        TextField(
          controller: _codeCtrl,
          decoration: const InputDecoration(
            labelText: AppStrings.trackingCodeLabel,
            prefixIcon: Icon(Icons.qr_code_2_rounded),
          ),
          onSubmitted: (_) => _lookup(),
        ),
        const SizedBox(height: 12),
        FilledButton(
          onPressed: _loading ? null : _lookup,
          child: const Text(AppStrings.trackButton),
        ),
        if (_error != null) ...[
          const SizedBox(height: 14),
          Text(_error!, style: const TextStyle(color: AppTokens.danger)),
        ],
        if (_result != null) ...[
          const SizedBox(height: 16),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _result!.trackingCode,
                    style: AppTokens.monoStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w700,
                      color: AppTokens.emerald,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text('الحالة: ${_result!.statusLabel}'),
                  Text('نوع الطلب: ${_result!.requestTypeLabel}'),
                  if (_result!.propertyCode != null)
                    Text('كود العقار: ${_result!.propertyCode}'),
                  if (_result!.reviewNotes != null &&
                      _result!.reviewNotes!.isNotEmpty)
                    Text('ملاحظات المراجعة: ${_result!.reviewNotes}'),
                ],
              ),
            ),
          ),
        ],
      ],
    );
  }
}

class _OwnerDashboardTab extends ConsumerStatefulWidget {
  const _OwnerDashboardTab({this.bootstrap});

  final BootstrapData? bootstrap;

  @override
  ConsumerState<_OwnerDashboardTab> createState() => _OwnerDashboardTabState();
}

class _OwnerDashboardTabState extends ConsumerState<_OwnerDashboardTab> {
  final _formKey = GlobalKey<FormState>();
  final _phoneCtrl = TextEditingController();
  final _refCtrl = TextEditingController();
  bool _loading = true;
  bool _submitting = false;
  String? _error;
  OwnerPortalDashboard? _dashboard;

  @override
  void initState() {
    super.initState();
    _loadDashboard();
  }

  @override
  void dispose() {
    _phoneCtrl.dispose();
    _refCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadDashboard() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final dash =
          await ref.read(publicRepositoryProvider).fetchOwnerPortalDashboard();
      if (!mounted) return;
      setState(() {
        _loading = false;
        _dashboard = dash;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = e.message;
      });
    }
  }

  Future<void> _login() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      await ref.read(publicRepositoryProvider).ownerPortalLogin(
            ownerPhone: _phoneCtrl.text.trim(),
            referenceCode: _refCtrl.text.trim(),
          );
      _phoneCtrl.clear();
      _refCtrl.clear();
      await _loadDashboard();
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _error = e.message);
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  Future<void> _openQuickRequestSheet(OwnerPortalProperty property) async {
    final priceCtrl = TextEditingController();
    final notesCtrl = TextEditingController();
    var requestType = 'price_change';
    var submitting = false;
    String? sheetError;

    final types = widget.bootstrap?.options.ownerRequestTypes ??
        const {
          'price_change': 'تعديل السعر',
          'report_sold': 'الإبلاغ عن البيع',
          'report_rented': 'الإبلاغ عن التأجير',
          'update_details': 'تحديث البيانات',
          'remove_listing': 'إيقاف العرض',
        };

    final result = await showModalBottomSheet<OwnerSubmissionResult>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppTokens.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) => Padding(
          padding: EdgeInsets.fromLTRB(
            16,
            16,
            16,
            MediaQuery.of(ctx).viewInsets.bottom + 16,
          ),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  '${property.code} • ${property.titleAr}',
                  style: Theme.of(ctx).textTheme.titleMedium?.copyWith(
                        fontWeight: FontWeight.w700,
                      ),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: requestType,
                  isExpanded: true,
                  decoration: const InputDecoration(
                    labelText: AppStrings.changeRequestTypeLabel,
                  ),
                  items: types.entries
                      .map((e) => DropdownMenuItem(
                            value: e.key,
                            child: Text(
                              e.value,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ))
                      .toList(),
                  onChanged: (v) =>
                      setSheetState(() => requestType = v ?? 'price_change'),
                ),
                if (requestType == 'price_change') ...[
                  const SizedBox(height: 10),
                  TextField(
                    controller: priceCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(
                      labelText: AppStrings.newPriceLabel,
                    ),
                  ),
                ],
                const SizedBox(height: 10),
                TextField(
                  controller: notesCtrl,
                  maxLines: 2,
                  decoration: const InputDecoration(
                    labelText: AppStrings.messageLabel,
                  ),
                ),
                if (sheetError != null) ...[
                  const SizedBox(height: 8),
                  Text(sheetError!,
                      style: const TextStyle(color: AppTokens.danger)),
                ],
                const SizedBox(height: 12),
                FilledButton(
                  onPressed: submitting
                      ? null
                      : () async {
                          setSheetState(() {
                            submitting = true;
                            sheetError = null;
                          });
                          try {
                            final res = await ref
                                .read(publicRepositoryProvider)
                                .submitOwnerPortalRequest(
                                  propertyCode: property.code,
                                  requestType: requestType,
                                  newAskingPrice: priceCtrl.text.trim(),
                                  notes: notesCtrl.text.trim(),
                                );
                            if (ctx.mounted) Navigator.pop(ctx, res);
                          } on ApiException catch (e) {
                            setSheetState(() {
                              submitting = false;
                              sheetError = e.message;
                            });
                          }
                        },
                  child: const Text(AppStrings.submit),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (result != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          backgroundColor: AppTokens.emerald,
          content: Text('${result.message} (${result.trackingCode})'),
        ),
      );
      await _loadDashboard();
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTokens.emerald),
      );
    }

    final dash = _dashboard;
    if (dash == null) {
      return ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text(
                      AppStrings.ownerLoginTitle,
                      style: Theme.of(context).textTheme.titleMedium?.copyWith(
                            fontWeight: FontWeight.w700,
                          ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      AppStrings.ownerLoginSubtitle,
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(
                            color: AppTokens.mutedInk,
                          ),
                    ),
                    const SizedBox(height: 14),
                    TextFormField(
                      controller: _phoneCtrl,
                      keyboardType: TextInputType.phone,
                      decoration: const InputDecoration(
                        labelText: AppStrings.phoneLabel,
                      ),
                      validator: (v) => (v == null || v.trim().length < 8)
                          ? AppStrings.phoneLabel
                          : null,
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: _refCtrl,
                      textDirection: TextDirection.ltr,
                      decoration: const InputDecoration(
                        labelText: AppStrings.ownerReferenceCodeLabel,
                      ),
                      validator: (v) => (v == null || v.trim().length < 3)
                          ? AppStrings.ownerReferenceCodeLabel
                          : null,
                    ),
                    if (_error != null) ...[
                      const SizedBox(height: 10),
                      Text(_error!,
                          style: const TextStyle(color: AppTokens.danger)),
                    ],
                    const SizedBox(height: 14),
                    FilledButton(
                      onPressed: _submitting ? null : _login,
                      child: const Text(AppStrings.ownerLoginButton),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      );
    }

    return RefreshIndicator(
      color: AppTokens.emerald,
      onRefresh: _loadDashboard,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            color: AppTokens.obsidian,
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          dash.ownerName,
                          style:
                              Theme.of(context).textTheme.titleMedium?.copyWith(
                                    color: Colors.white,
                                    fontWeight: FontWeight.w700,
                                  ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          dash.maskedPhone,
                          style: AppTokens.monoStyle(color: Colors.white70),
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    tooltip: AppStrings.logoutButton,
                    onPressed: () async {
                      await ref
                          .read(publicRepositoryProvider)
                          .ownerPortalLogout();
                      await _loadDashboard();
                    },
                    icon: const Icon(Icons.logout_rounded, color: Colors.white),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 10),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: AppTokens.recess,
              borderRadius: BorderRadius.circular(12),
            ),
            child: const Text(
              AppStrings.ownerPrivacyNote,
              style: TextStyle(fontSize: 12, color: AppTokens.emerald),
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: Card(
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Column(
                      children: [
                        const Text(AppStrings.ownerViewingsCountLabel,
                            style: TextStyle(fontSize: 12)),
                        const SizedBox(height: 4),
                        Text(
                          '${dash.totalViewings}',
                          style: AppTokens.monoStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Card(
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Column(
                      children: [
                        const Text(AppStrings.ownerInquiriesCountLabel,
                            style: TextStyle(fontSize: 12)),
                        const SizedBox(height: 4),
                        Text(
                          '${dash.totalInquiries}',
                          style: AppTokens.monoStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          for (final prop in dash.properties) ...[
            Card(
              child: Padding(
                padding: const EdgeInsets.all(14),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          prop.code,
                          style: AppTokens.monoStyle(
                            color: AppTokens.brassDark,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                        Text(
                          '${prop.reviewStatusLabel} • ${prop.availabilityStatusLabel}',
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppTokens.emerald,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      prop.titleAr,
                      style: Theme.of(context).textTheme.titleSmall?.copyWith(
                            fontWeight: FontWeight.w700,
                          ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '${prop.locationNameAr} • ${AppStrings.ownerViewingsCountLabel}: ${prop.viewingsCount} • ${AppStrings.ownerInquiriesCountLabel}: ${prop.inquiriesCount}',
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppTokens.mutedInk,
                      ),
                    ),
                    const SizedBox(height: 10),
                    OutlinedButton.icon(
                      onPressed: () => _openQuickRequestSheet(prop),
                      icon: const Icon(Icons.edit_note_rounded, size: 18),
                      label: const Text(AppStrings.ownerRequestUpdateCta),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 10),
          ],
        ],
      ),
    );
  }
}
