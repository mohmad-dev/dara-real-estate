import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/l10n/app_strings.dart';
import '../../core/network/api_exception.dart';
import '../../core/theme/app_tokens.dart';
import '../../data/models/staff_models.dart';
import '../../state/app_providers.dart';

class InquiriesTab extends ConsumerStatefulWidget {
  const InquiriesTab({super.key});

  @override
  ConsumerState<InquiriesTab> createState() => _InquiriesTabState();
}

class _InquiriesTabState extends ConsumerState<InquiriesTab> {
  late Future<List<StaffInquiry>> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<List<StaffInquiry>> _load() async {
    final res = await ref.read(staffRepositoryProvider).fetchInquiries();
    return res.items;
  }

  Future<void> _updateStatus(StaffInquiry inquiry) async {
    var status = inquiry.status;
    final closedCtrl = TextEditingController();
    String? err;

    final updated = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppTokens.surface,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) => Padding(
          padding: EdgeInsets.fromLTRB(
            16,
            16,
            16,
            MediaQuery.of(ctx).viewInsets.bottom + 16,
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                AppStrings.updateStatusButton,
                style: Theme.of(ctx).textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
              ),
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: status,
                items: const [
                  DropdownMenuItem(value: 'new', child: Text('جديد')),
                  DropdownMenuItem(value: 'assigned', child: Text('معيّن')),
                  DropdownMenuItem(value: 'contacted', child: Text('تم التواصل')),
                  DropdownMenuItem(
                    value: 'converted_to_viewing',
                    child: Text('تم التحويل لمعاينة'),
                  ),
                  DropdownMenuItem(value: 'closed', child: Text('مغلق')),
                ],
                onChanged: (v) => setSheetState(() => status = v ?? status),
              ),
              if (status == 'closed') ...[
                const SizedBox(height: 10),
                TextField(
                  controller: closedCtrl,
                  decoration: const InputDecoration(
                    labelText: AppStrings.closedReasonLabel,
                  ),
                ),
              ],
              if (err != null) ...[
                const SizedBox(height: 8),
                Text(err!, style: const TextStyle(color: AppTokens.danger)),
              ],
              const SizedBox(height: 12),
              FilledButton(
                onPressed: () async {
                  try {
                    await ref.read(staffRepositoryProvider).updateInquiryStatus(
                          inquiryId: inquiry.id,
                          status: status,
                          closedReason: closedCtrl.text.trim(),
                        );
                    if (ctx.mounted) Navigator.pop(ctx, true);
                  } on ApiException catch (e) {
                    setSheetState(() => err = e.message);
                  }
                },
                child: const Text(AppStrings.save),
              ),
            ],
          ),
        ),
      ),
    );

    if (updated == true && mounted) {
      setState(() => _future = _load());
    }
  }

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      color: AppTokens.emerald,
      onRefresh: () async {
        setState(() => _future = _load());
        await _future;
      },
      child: FutureBuilder<List<StaffInquiry>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(
              child: CircularProgressIndicator(color: AppTokens.emerald),
            );
          }
          if (snapshot.hasError) {
            return Center(child: Text(snapshot.error.toString()));
          }
          final items = snapshot.data ?? const [];
          if (items.isEmpty) {
            return const Center(child: Text('لا توجد استفسارات ضمن نطاقك.'));
          }

          return ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: items.length,
            separatorBuilder: (context, index) => const SizedBox(height: 10),
            itemBuilder: (context, index) {
              final inq = items[index];
              return Card(
                child: ListTile(
                  onTap: () => _updateStatus(inq),
                  title: Text(
                    '${inq.customerName ?? ''} • ${inq.inquiryTypeLabel}',
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                  subtitle: Text(
                    '${inq.statusLabel}'
                    '${inq.propertyCode != null ? ' • ${inq.propertyCode}' : ''}',
                  ),
                  trailing: const Icon(Icons.edit_outlined, size: 18),
                ),
              );
            },
          );
        },
      ),
    );
  }
}
