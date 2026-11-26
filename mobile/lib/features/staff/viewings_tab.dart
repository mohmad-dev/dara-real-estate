import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/l10n/app_strings.dart';
import '../../core/network/api_exception.dart';
import '../../core/theme/app_tokens.dart';
import '../../data/models/listing_models.dart';
import '../../data/models/staff_models.dart';
import '../../state/app_providers.dart';

class ViewingsTab extends ConsumerStatefulWidget {
  const ViewingsTab({super.key});

  @override
  ConsumerState<ViewingsTab> createState() => _ViewingsTabState();
}

class _ViewingsTabState extends ConsumerState<ViewingsTab> {
  bool _upcomingOnly = true;
  late Future<List<StaffViewing>> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<List<StaffViewing>> _load() async {
    final res = await ref
        .read(staffRepositoryProvider)
        .fetchViewings(upcoming: _upcomingOnly);
    return res.items;
  }

  Future<void> _openViewingActions(StaffViewing viewing) async {
    var status = viewing.status;
    final dateCtrl = TextEditingController(text: viewing.scheduledAt);
    final notesCtrl = TextEditingController();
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
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  viewing.propertyTitleAr ?? viewing.propertyCode ?? '',
                  style: Theme.of(ctx).textTheme.titleMedium?.copyWith(
                        fontWeight: FontWeight.w700,
                      ),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: status,
                  decoration: const InputDecoration(
                    labelText: AppStrings.updateStatusButton,
                  ),
                  items: const [
                    DropdownMenuItem(value: 'scheduled', child: Text('مجدولة')),
                    DropdownMenuItem(value: 'confirmed', child: Text('مؤكدة')),
                    DropdownMenuItem(value: 'completed', child: Text('مكتملة')),
                    DropdownMenuItem(value: 'cancelled', child: Text('ملغاة')),
                    DropdownMenuItem(value: 'no_show', child: Text('لم يحضر')),
                  ],
                  onChanged: (v) => setSheetState(() => status = v ?? status),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: notesCtrl,
                  decoration: const InputDecoration(
                    labelText: AppStrings.messageLabel,
                  ),
                ),
                if (err != null) ...[
                  const SizedBox(height: 8),
                  Text(err!, style: const TextStyle(color: AppTokens.danger)),
                ],
                const SizedBox(height: 12),
                FilledButton(
                  onPressed: () async {
                    try {
                      await ref
                          .read(staffRepositoryProvider)
                          .updateViewingStatus(
                            viewingId: viewing.id,
                            status: status,
                            agentNotes: notesCtrl.text.trim(),
                          );
                      if (ctx.mounted) Navigator.pop(ctx, true);
                    } on ApiException catch (e) {
                      setSheetState(() => err = e.message);
                    }
                  },
                  child: const Text(AppStrings.updateStatusButton),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: dateCtrl,
                  textDirection: TextDirection.ltr,
                  decoration: const InputDecoration(
                    labelText: 'ISO DateTime (e.g. 2026-12-15T14:00:00Z)',
                  ),
                ),
                const SizedBox(height: 8),
                OutlinedButton(
                  onPressed: () async {
                    try {
                      await ref.read(staffRepositoryProvider).rescheduleViewing(
                            viewingId: viewing.id,
                            scheduledAt: dateCtrl.text.trim(),
                            agentNotes: notesCtrl.text.trim(),
                          );
                      if (ctx.mounted) Navigator.pop(ctx, true);
                    } on ApiException catch (e) {
                      setSheetState(() => err = e.message);
                    }
                  },
                  child: const Text(AppStrings.rescheduleButton),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (updated == true && mounted) {
      setState(() => _future = _load());
    }
  }

  Future<void> _openScheduleModal() async {
    List<StaffCustomer> customers = const [];
    List<ListingSummary> listings = const [];
    try {
      final results = await Future.wait([
        ref.read(staffRepositoryProvider).fetchCustomers(),
        ref.read(publicRepositoryProvider).fetchListings(perPage: 40),
      ]);
      customers = (results[0] as PaginatedResponse<StaffCustomer>).items;
      listings = (results[1] as PaginatedResponse<ListingSummary>).items;
    } catch (_) {
      // Allow fallback manual IDs if preload fails.
    }

    if (!mounted) return;

    int? selectedCustomerId = customers.firstOrNull?.id;
    ListingSummary? selectedListing = listings.firstOrNull;
    final customerIdCtrl =
        TextEditingController(text: selectedCustomerId?.toString() ?? '');
    final propertyIdCtrl = TextEditingController(
        text: selectedListing?.property.id.toString() ?? '');
    final notesCtrl = TextEditingController();
    var selectedDate = DateTime.now().add(const Duration(days: 1));
    var selectedTime = const TimeOfDay(hour: 13, minute: 0);
    var submitting = false;
    String? err;

    final created = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppTokens.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          final scheduledDt = DateTime(
            selectedDate.year,
            selectedDate.month,
            selectedDate.day,
            selectedTime.hour,
            selectedTime.minute,
          );
          final formattedDate =
              '${scheduledDt.year}-${scheduledDt.month.toString().padLeft(2, '0')}-${scheduledDt.day.toString().padLeft(2, '0')} '
              '${scheduledDt.hour.toString().padLeft(2, '0')}:${scheduledDt.minute.toString().padLeft(2, '0')}';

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
                    AppStrings.scheduleViewingButton,
                    style: Theme.of(ctx).textTheme.titleMedium?.copyWith(
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                  const SizedBox(height: 12),
                  if (customers.isNotEmpty)
                    DropdownButtonFormField<int>(
                      initialValue: selectedCustomerId,
                      isExpanded: true,
                      decoration: const InputDecoration(
                        labelText: AppStrings.selectCustomerLabel,
                      ),
                      items: customers
                          .map(
                            (c) => DropdownMenuItem(
                              value: c.id,
                              child: Text(
                                '${c.name} (${c.maskedPhone})',
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          )
                          .toList(),
                      onChanged: (v) => setSheetState(() {
                        selectedCustomerId = v;
                        customerIdCtrl.text = v?.toString() ?? '';
                      }),
                    )
                  else
                    TextField(
                      controller: customerIdCtrl,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(
                        labelText: '${AppStrings.selectCustomerLabel} (ID)',
                      ),
                    ),
                  const SizedBox(height: 10),
                  if (listings.isNotEmpty)
                    DropdownButtonFormField<int>(
                      initialValue: selectedListing?.property.id,
                      isExpanded: true,
                      decoration: const InputDecoration(
                        labelText: AppStrings.selectPropertyLabel,
                      ),
                      items: listings
                          .map(
                            (l) => DropdownMenuItem(
                              value: l.property.id,
                              child: Text(
                                '${l.property.code} • ${l.property.titleAr}',
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          )
                          .toList(),
                      onChanged: (v) => setSheetState(() {
                        selectedListing = listings
                            .where((l) => l.property.id == v)
                            .firstOrNull;
                        propertyIdCtrl.text = v?.toString() ?? '';
                      }),
                    )
                  else
                    TextField(
                      controller: propertyIdCtrl,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(
                        labelText: '${AppStrings.selectPropertyLabel} (ID)',
                      ),
                    ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () async {
                            final picked = await showDatePicker(
                              context: ctx,
                              initialDate: selectedDate,
                              firstDate: DateTime.now(),
                              lastDate:
                                  DateTime.now().add(const Duration(days: 90)),
                            );
                            if (picked != null) {
                              setSheetState(() => selectedDate = picked);
                            }
                          },
                          icon: const Icon(Icons.calendar_today_outlined, size: 16),
                          label: const Text(AppStrings.pickDateButton),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () async {
                            final picked = await showTimePicker(
                              context: ctx,
                              initialTime: selectedTime,
                            );
                            if (picked != null) {
                              setSheetState(() => selectedTime = picked);
                            }
                          },
                          icon: const Icon(Icons.access_time_outlined, size: 16),
                          label: const Text(AppStrings.pickTimeButton),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    formattedDate,
                    textAlign: TextAlign.center,
                    style: AppTokens.monoStyle(
                      color: AppTokens.emerald,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: notesCtrl,
                    maxLines: 2,
                    decoration: const InputDecoration(
                      labelText: AppStrings.messageLabel,
                    ),
                  ),
                  if (err != null) ...[
                    const SizedBox(height: 8),
                    Text(err!, style: const TextStyle(color: AppTokens.danger)),
                  ],
                  const SizedBox(height: 12),
                  FilledButton(
                    onPressed: submitting
                        ? null
                        : () async {
                            final cId = int.tryParse(customerIdCtrl.text.trim());
                            final pId = int.tryParse(propertyIdCtrl.text.trim());
                            if (cId == null || pId == null) {
                              setSheetState(
                                  () => err = AppStrings.genericError);
                              return;
                            }
                            setSheetState(() {
                              submitting = true;
                              err = null;
                            });
                            try {
                              await ref
                                  .read(staffRepositoryProvider)
                                  .scheduleViewing(
                                    propertyId: pId,
                                    customerId: cId,
                                    listingId: selectedListing?.id,
                                    scheduledAt: scheduledDt.toIso8601String(),
                                    agentNotes: notesCtrl.text.trim(),
                                  );
                              if (ctx.mounted) Navigator.pop(ctx, true);
                            } on ApiException catch (e) {
                              setSheetState(() {
                                submitting = false;
                                err = e.message;
                              });
                            }
                          },
                    child: const Text(AppStrings.scheduleViewingButton),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );

    if (created == true && mounted) {
      setState(() => _future = _load());
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          backgroundColor: AppTokens.emerald,
          content: Text('تمت جدولة المعاينة بنجاح.'),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
          child: Row(
            children: [
              Expanded(
                child: SwitchListTile(
                  value: _upcomingOnly,
                  contentPadding: EdgeInsets.zero,
                  title: const Text(AppStrings.upcomingOnlyLabel),
                  onChanged: (v) {
                    setState(() {
                      _upcomingOnly = v;
                      _future = _load();
                    });
                  },
                ),
              ),
              FilledButton.icon(
                onPressed: _openScheduleModal,
                icon: const Icon(Icons.add_rounded, size: 18),
                label: const Text(AppStrings.scheduleViewingButton),
              ),
            ],
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            color: AppTokens.emerald,
            onRefresh: () async {
              setState(() => _future = _load());
              await _future;
            },
            child: FutureBuilder<List<StaffViewing>>(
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
                  return const Center(child: Text('لا توجد معاينات مطابقة.'));
                }

                return ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: items.length,
                  separatorBuilder: (context, index) =>
                      const SizedBox(height: 10),
                  itemBuilder: (context, index) {
                    final v = items[index];
                    return Card(
                      child: ListTile(
                        onTap: () => _openViewingActions(v),
                        title: Text(
                          '${v.propertyCode ?? ''} • ${v.customerName ?? ''}',
                          style: const TextStyle(fontWeight: FontWeight.w600),
                        ),
                        subtitle: Text('${v.statusLabel} • ${v.scheduledAt}'),
                        trailing: const Icon(Icons.chevron_right_rounded),
                      ),
                    );
                  },
                );
              },
            ),
          ),
        ),
      ],
    );
  }
}
