import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/l10n/app_strings.dart';
import '../../core/network/api_exception.dart';
import '../../core/theme/app_tokens.dart';
import '../../data/models/staff_models.dart';
import '../../state/app_providers.dart';

class CustomersTab extends ConsumerStatefulWidget {
  const CustomersTab({super.key});

  @override
  ConsumerState<CustomersTab> createState() => _CustomersTabState();
}

class _CustomersTabState extends ConsumerState<CustomersTab> {
  late Future<List<StaffCustomer>> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<List<StaffCustomer>> _load() async {
    final res = await ref.read(staffRepositoryProvider).fetchCustomers();
    return res.items;
  }

  Future<void> _openCustomerActions(StaffCustomer customer) async {
    String? revealedPhone;
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppTokens.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          final reasonCtrl = TextEditingController();
          final summaryCtrl = TextEditingController();
          var channel = 'call';
          String? sheetError;

          return Padding(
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
                    customer.name,
                    style: Theme.of(ctx).textTheme.titleMedium?.copyWith(
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    'الهاتف: ${revealedPhone ?? customer.maskedPhone}',
                    style: AppTokens.monoStyle(
                      color: revealedPhone != null
                          ? AppTokens.emerald
                          : AppTokens.mutedInk,
                    ),
                  ),
                  if (customer.canRevealPhone && revealedPhone == null) ...[
                    const SizedBox(height: 12),
                    TextField(
                      controller: reasonCtrl,
                      decoration: const InputDecoration(
                        labelText: AppStrings.revealPhoneReasonLabel,
                      ),
                    ),
                    const SizedBox(height: 8),
                    OutlinedButton.icon(
                      onPressed: () async {
                        if (reasonCtrl.text.trim().length < 3) {
                          setSheetState(
                            () => sheetError = AppStrings.revealPhoneReasonLabel,
                          );
                          return;
                        }
                        try {
                          final phone = await ref
                              .read(staffRepositoryProvider)
                              .revealCustomerPhone(
                                customerId: customer.id,
                                reason: reasonCtrl.text.trim(),
                              );
                          setSheetState(() {
                            revealedPhone = phone;
                            sheetError = null;
                          });
                        } on ApiException catch (e) {
                          setSheetState(() => sheetError = e.message);
                        }
                      },
                      icon: const Icon(Icons.visibility_outlined, size: 18),
                      label: const Text(AppStrings.revealPhoneButton),
                    ),
                  ],
                  const SizedBox(height: 14),
                  const Divider(),
                  const SizedBox(height: 12),
                  Text(
                    AppStrings.logInteractionButton,
                    style: Theme.of(ctx).textTheme.titleSmall?.copyWith(
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                  const SizedBox(height: 8),
                  DropdownButtonFormField<String>(
                    initialValue: channel,
                    decoration: const InputDecoration(
                      labelText: AppStrings.interactionChannelLabel,
                    ),
                    items: const [
                      DropdownMenuItem(value: 'call', child: Text('مكالمة')),
                      DropdownMenuItem(value: 'whatsapp', child: Text('واتساب')),
                      DropdownMenuItem(value: 'viewing', child: Text('معاينة')),
                      DropdownMenuItem(value: 'meeting', child: Text('اجتماع')),
                    ],
                    onChanged: (v) => channel = v ?? 'call',
                  ),
                  const SizedBox(height: 8),
                  TextField(
                    controller: summaryCtrl,
                    maxLines: 2,
                    decoration: const InputDecoration(
                      labelText: AppStrings.interactionSummaryLabel,
                    ),
                  ),
                  if (sheetError != null) ...[
                    const SizedBox(height: 6),
                    Text(
                      sheetError!,
                      style: const TextStyle(color: AppTokens.danger),
                    ),
                  ],
                  const SizedBox(height: 12),
                  FilledButton(
                    onPressed: () async {
                      if (summaryCtrl.text.trim().length < 2) return;
                      try {
                        final messenger = ScaffoldMessenger.of(context);
                        final msg = await ref
                            .read(staffRepositoryProvider)
                            .logInteraction(
                              customerId: customer.id,
                              channel: channel,
                              summary: summaryCtrl.text.trim(),
                            );
                        if (ctx.mounted) {
                          Navigator.pop(ctx);
                          messenger.showSnackBar(
                            SnackBar(
                              backgroundColor: AppTokens.emerald,
                              content: Text(msg),
                            ),
                          );
                        }
                      } on ApiException catch (e) {
                        setSheetState(() => sheetError = e.message);
                      }
                    },
                    child: const Text(AppStrings.save),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
    if (mounted) {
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
      child: FutureBuilder<List<StaffCustomer>>(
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
            return const Center(child: Text('لا يوجد عملاء مسجلون ضمن نطاقك.'));
          }

          return ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: items.length,
            separatorBuilder: (context, index) => const SizedBox(height: 10),
            itemBuilder: (context, index) {
              final c = items[index];
              return Card(
                child: ListTile(
                  onTap: () => _openCustomerActions(c),
                  title: Text(
                    c.name,
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                  subtitle: Text(
                    '${c.maskedPhone} • ${c.statusLabel}',
                    style: AppTokens.monoStyle(
                      fontSize: 12,
                      color: AppTokens.mutedInk,
                    ),
                  ),
                  trailing: const Icon(Icons.chevron_right_rounded),
                ),
              );
            },
          );
        },
      ),
    );
  }
}
