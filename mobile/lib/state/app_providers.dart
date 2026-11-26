import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../core/network/api_client.dart';
import '../core/network/token_storage.dart';
import '../data/models/bootstrap_models.dart';
import '../data/models/staff_models.dart';
import '../data/repositories/public_repository.dart';
import '../data/repositories/staff_repository.dart';

final sharedPreferencesProvider = Provider<SharedPreferences>((ref) {
  throw UnimplementedError('SharedPreferences must be overridden in main()');
});

final tokenStoreProvider = Provider<TokenStore>((ref) {
  return SecureTokenStore();
});

final apiClientProvider = Provider<ApiClient>((ref) {
  return ApiClient(
    tokenStore: ref.watch(tokenStoreProvider),
    onAuthInvalidated: () {
      ref.read(authProvider.notifier).forceClear();
    },
  );
});

final publicRepositoryProvider = Provider<PublicRepository>((ref) {
  return PublicRepository(ref.watch(apiClientProvider));
});

final staffRepositoryProvider = Provider<StaffRepository>((ref) {
  return StaffRepository(ref.watch(apiClientProvider));
});

final bootstrapProvider = FutureProvider<BootstrapData>((ref) async {
  return ref.watch(publicRepositoryProvider).fetchBootstrap();
});

class CatalogFilterState {
  const CatalogFilterState({
    this.section = 'sale',
    this.q = '',
    this.locationId,
    this.category,
    this.finishingStatus,
    this.minPrice = '',
    this.maxPrice = '',
    this.minArea = '',
    this.maxArea = '',
    this.sort = 'latest',
  });

  final String section;
  final String q;
  final int? locationId;
  final String? category;
  final String? finishingStatus;
  final String minPrice;
  final String maxPrice;
  final String minArea;
  final String maxArea;
  final String sort;

  bool get hasExtraFilters =>
      q.trim().isNotEmpty ||
      locationId != null ||
      category != null ||
      finishingStatus != null ||
      minPrice.trim().isNotEmpty ||
      maxPrice.trim().isNotEmpty ||
      minArea.trim().isNotEmpty ||
      maxArea.trim().isNotEmpty ||
      sort != 'latest';

  CatalogFilterState copyWith({
    String? section,
    String? q,
    int? locationId,
    bool clearLocation = false,
    String? category,
    bool clearCategory = false,
    String? finishingStatus,
    bool clearFinishing = false,
    String? minPrice,
    String? maxPrice,
    String? minArea,
    String? maxArea,
    String? sort,
  }) {
    return CatalogFilterState(
      section: section ?? this.section,
      q: q ?? this.q,
      locationId: clearLocation ? null : (locationId ?? this.locationId),
      category: clearCategory ? null : (category ?? this.category),
      finishingStatus:
          clearFinishing ? null : (finishingStatus ?? this.finishingStatus),
      minPrice: minPrice ?? this.minPrice,
      maxPrice: maxPrice ?? this.maxPrice,
      minArea: minArea ?? this.minArea,
      maxArea: maxArea ?? this.maxArea,
      sort: sort ?? this.sort,
    );
  }
}

class CatalogFilterNotifier extends Notifier<CatalogFilterState> {
  @override
  CatalogFilterState build() => const CatalogFilterState();

  void update(CatalogFilterState next) => state = next;

  void setSection(String section) {
    state = state.copyWith(section: section);
  }

  void setKeyword(String q) {
    state = state.copyWith(q: q);
  }

  void reset() {
    state = CatalogFilterState(section: state.section);
  }
}

final catalogFilterProvider =
    NotifierProvider<CatalogFilterNotifier, CatalogFilterState>(
  CatalogFilterNotifier.new,
);

class SavedListingsState {
  const SavedListingsState({
    this.favoriteCodes = const [],
    this.compareCodes = const [],
  });

  final List<String> favoriteCodes;
  final List<String> compareCodes;

  bool isFavorite(String code) => favoriteCodes.contains(code);
  bool isCompared(String code) => compareCodes.contains(code);

  List<String> get allSavedCodes =>
      {...favoriteCodes, ...compareCodes}.toList(growable: false);
}

class SavedListingsNotifier extends Notifier<SavedListingsState> {
  static const _favKey = 'saved_favorite_codes';
  static const _cmpKey = 'saved_compare_codes';

  @override
  SavedListingsState build() {
    final prefs = ref.watch(sharedPreferencesProvider);
    return SavedListingsState(
      favoriteCodes: prefs.getStringList(_favKey) ?? const [],
      compareCodes: prefs.getStringList(_cmpKey) ?? const [],
    );
  }

  void toggleFavorite(String code) {
    final normalized = code.trim().toUpperCase();
    final next = List<String>.from(state.favoriteCodes);
    if (next.contains(normalized)) {
      next.remove(normalized);
    } else {
      next.add(normalized);
    }
    state = SavedListingsState(
      favoriteCodes: next,
      compareCodes: state.compareCodes,
    );
    unawaited(ref.read(sharedPreferencesProvider).setStringList(_favKey, next));
  }

  bool toggleCompare(String code) {
    final normalized = code.trim().toUpperCase();
    final next = List<String>.from(state.compareCodes);
    if (next.contains(normalized)) {
      next.remove(normalized);
    } else {
      if (next.length >= 3) {
        return false;
      }
      next.add(normalized);
    }
    state = SavedListingsState(
      favoriteCodes: state.favoriteCodes,
      compareCodes: next,
    );
    unawaited(ref.read(sharedPreferencesProvider).setStringList(_cmpKey, next));
    return true;
  }

  void clearAll() {
    state = const SavedListingsState();
    final prefs = ref.read(sharedPreferencesProvider);
    unawaited(prefs.remove(_favKey));
    unawaited(prefs.remove(_cmpKey));
  }
}

final savedListingsProvider =
    NotifierProvider<SavedListingsNotifier, SavedListingsState>(
  SavedListingsNotifier.new,
);

class AuthController extends AsyncNotifier<StaffUser?> {
  @override
  Future<StaffUser?> build() async {
    final token = await ref.read(tokenStoreProvider).readToken();
    if (token == null || token.isEmpty) {
      return null;
    }

    try {
      return await ref.read(staffRepositoryProvider).me();
    } catch (_) {
      await ref.read(tokenStoreProvider).deleteToken();
      return null;
    }
  }

  Future<void> login({
    required String email,
    required String password,
    String deviceName = 'flutter-mobile',
  }) async {
    state = const AsyncLoading();
    state = await AsyncValue.guard(() async {
      return ref.read(staffRepositoryProvider).login(
            email: email,
            password: password,
            deviceName: deviceName,
          );
    });
  }

  Future<void> refreshProfile() async {
    final user = await ref.read(staffRepositoryProvider).me();
    state = AsyncData(user);
  }

  Future<void> logout() async {
    try {
      await ref.read(staffRepositoryProvider).logout();
    } finally {
      state = const AsyncData(null);
    }
  }

  void forceClear() {
    state = const AsyncData(null);
  }
}

final authProvider = AsyncNotifierProvider<AuthController, StaffUser?>(
  AuthController.new,
);
