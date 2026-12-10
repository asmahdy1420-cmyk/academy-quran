import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';

import 'package:rattil/app/di/services.dart';
import 'package:rattil/core/auth/account.dart';
import 'package:rattil/core/auth/account_store.dart';
import 'package:rattil/core/auth/session_cubit.dart';
import 'package:rattil/core/auth/session_holder.dart';
import 'package:rattil/core/auth/session_repository.dart';
import 'package:rattil/core/config.dart';
import 'package:rattil/core/network/api_client.dart';
import 'package:rattil/core/prefs/app_prefs.dart';
import 'package:rattil/shared/motion/juice.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/intl.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:shared_preferences_platform_interface/in_memory_shared_preferences_async.dart';
import 'package:shared_preferences_platform_interface/shared_preferences_async_platform_interface.dart';
import 'package:url_launcher_platform_interface/link.dart';
import 'package:url_launcher_platform_interface/url_launcher_platform_interface.dart';

typedef Reply = (int, Object?);

/// The API for tests: answers by method and path ("GET family/lessons",
/// "*" matches one segment), records every request, and can drop the
/// connection.
class FakeApi implements HttpClientAdapter {
  final _routes = <(String, RegExp, Reply Function(RequestOptions), Map<String, String>)>[];
  final requests = <RequestOptions>[];

  /// Answers [method] [path] with [json]; [headers] go with it (Retry-After…).
  void on(String method, String path, Object? json, {int status = 200, Map<String, String> headers = const {}}) =>
      onWith(method, path, (_) => (status, json), headers: headers);

  void onWith(String method, String path, Reply Function(RequestOptions r) reply, {Map<String, String> headers = const {}}) {
    final pattern = RegExp('^${path.split('/').map((s) => s == '*' ? '[^/]+' : RegExp.escape(s)).join('/')}\$');
    _routes.insert(0, (method, pattern, reply, headers));
  }

  List<RequestOptions> sent(String method, String path) => requests.where((r) => r.method == method && r.path == path).toList();

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) async {
    requests.add(options);
    for (final (method, pattern, reply, extra) in _routes) {
      if (method == options.method && pattern.hasMatch(options.path)) {
        final (status, json) = reply(options);
        return ResponseBody.fromString(
          json == null ? '' : jsonEncode(json),
          status,
          headers: {
            Headers.contentTypeHeader: ['application/json'],
            for (final MapEntry(:key, :value) in extra.entries) key: [value],
          },
        );
      }
    }
    return ResponseBody.fromString(
      jsonEncode({'type': 'not-found', 'title': 'غير موجود.', 'status': 404}),
      404,
      headers: {
        Headers.contentTypeHeader: ['application/json'],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

/// An adapter that loses the network for the first [failures] calls.
class Flaky implements HttpClientAdapter {
  Flaky(this.inner, {this.failures = 1});

  final HttpClientAdapter inner;
  int failures;
  final seen = <RequestOptions>[];

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) {
    seen.add(options);
    if (failures-- > 0) throw const SocketLikeError();
    return inner.fetch(options, requestStream, cancelFuture);
  }

  @override
  void close({bool force = false}) {}
}

class SocketLikeError implements Exception {
  const SocketLikeError();
}

/// The phone's browser and other apps (a lesson's outside room, the privacy
/// pages): records each link and its mode, and opens nothing. [opens] false
/// answers as a phone with no app for the link.
class FakeLauncher extends UrlLauncherPlatform {
  FakeLauncher._();

  /// Stands in for the platform's launcher until the next [install].
  static FakeLauncher install() {
    final fake = FakeLauncher._();
    UrlLauncherPlatform.instance = fake;
    return fake;
  }

  final opened = <(String, PreferredLaunchMode)>[];
  bool opens = true;

  List<String> get urls => [for (final (url, _) in opened) url];

  @override
  LinkDelegate? get linkDelegate => null;

  @override
  Future<bool> canLaunch(String url) async => opens;

  @override
  Future<bool> launchUrl(String url, LaunchOptions options) async {
    opened.add((url, options.mode));
    return opens;
  }
}

/// A whole app wired to a [FakeApi], with secrets and preferences in memory.
class TestApp {
  TestApp._(this.api, this.secrets, this.holder, this.client, this.session, this.services);

  static Future<TestApp> create({
    List<Account> accounts = const [],
    String? current,
    String? appVersion,
    bool seenIntro = true,
  }) async {
    SharedPreferencesAsyncPlatform.instance = InMemorySharedPreferencesAsync.empty();
    // The slides about the app come on a phone's first opening; tests start past them unless they are what is tested.
    if (seenIntro) await AppPrefs(SharedPreferencesAsync()).setSeenIntro();
    // No audio or haptics plugins in widget tests.
    Juice.enabled = false;
    final api = FakeApi();
    final dio = Dio()..httpClientAdapter = api;
    final secrets = MemorySecrets();
    final store = AccountStore(secrets);
    if (accounts.isNotEmpty) await store.save(accounts, current ?? accounts.first.id);
    final holder = SessionHolder();
    final client = ApiClient(
      config: const AppConfig(apiBaseUrl: 'http://api.test/api/v1'),
      context: holder,
      dio: dio,
    );
    final session = SessionCubit(
      holder: holder,
      store: store,
      prefs: AppPrefs(SharedPreferencesAsync()),
      repository: SessionRepository(client),
      deviceTimezone: 'Asia/Riyadh',
      deviceLocale: 'ar',
      appVersion: appVersion,
    );
    return TestApp._(api, secrets, holder, client, session, Services(client));
  }

  final FakeApi api;
  final MemorySecrets secrets;
  final SessionHolder holder;
  final ApiClient client;
  final SessionCubit session;
  final Services services;
}

Map<String, Object?> time(String utc, String local, {String zone = 'Asia/Riyadh', String label = ''}) => {
  'utc': utc,
  'local': local,
  'timezone': zone,
  'label': label,
};

const guardian = Account(
  academySlug: 'demo',
  academyNameAr: 'أكاديمية النور',
  academyNameEn: 'Noor Academy',
  userId: 'u-guardian',
  userName: 'رامي فؤاد',
  roles: ['guardian'],
  token: 'token-guardian',
);

Map<String, Object?> branding() => {
  'data': {
    'name': {'ar': 'أكاديمية النور', 'en': 'Noor Academy'},
    'tokens': {
      'primary': '#1D5FB8',
      'attention': '#B7791F',
      'danger': '#B42318',
      'info': '#1D5FB8',
      'neutral': 'stone',
      'heading_font': 'Readex Pro',
      'body_font': 'IBM Plex Sans Arabic',
      'radius': 'soft',
    },
    'logo_url': null,
  },
};

/// The open account's profile: [timeFormat] is their own choice (null: the
/// academy's, [academyTimeFormat]).
Map<String, Object?> me({bool mismatch = false, String? timeFormat, String academyTimeFormat = 'h12'}) => {
  'data': meJson(mismatch: mismatch, timeFormat: timeFormat, academyTimeFormat: academyTimeFormat),
};

Map<String, Object?> meJson({bool mismatch = false, String? timeFormat, String academyTimeFormat = 'h12'}) => {
  'id': 'u-guardian',
  'name': 'رامي فؤاد',
  'timezone': 'Asia/Riyadh',
  'display_timezone': 'Asia/Riyadh',
  'timezone_mismatch': mismatch,
  'time_format': timeFormat ?? academyTimeFormat,
  'time_format_choice': timeFormat,
  'email': 'rami@demo.test',
  'can_change_contact': true,
  'academy': {
    'id': 'a1',
    'slug': 'demo',
    'name_ar': 'أكاديمية النور',
    'name_en': 'Noor Academy',
    'default_timezone': 'Asia/Riyadh',
    'time_format': academyTimeFormat,
  },
};

/// Dates and clocks in Latin digits, as the app's bootstrap sets them, for
/// this test only (the others, and the goldens, keep the test's default).
void latinDigitsInDates() {
  DateFormat.useNativeDigitsByDefaultFor('ar', false);
  addTearDown(() => DateFormat.useNativeDigitsByDefaultFor('ar', true));
}

Map<String, Object?> lesson(String id, {bool canCancel = true, String status = 'scheduled'}) => {
  'id': id,
  'starts_at': time('2099-10-11T16:00:00Z', '2099-10-11T19:00:00+03:00'),
  'ends_at': time('2099-10-11T16:45:00Z', '2099-10-11T19:45:00+03:00'),
  'minutes': 45,
  'subject': 'لغة عربية',
  'with': 'أ. منى إبراهيم',
  'status': status,
  'status_label': 'محجوزة',
  'type': 'regular',
  'type_label': null,
  'unfunded': false,
  'join': {'open': false, 'opens_at': null},
  'substitute_for': null,
  'can_cancel': canCancel,
  'can_refuse_substitute': false,
  'cancelled_because': null,
};

/// The family's tabs, answered with one child and one lesson.
void familyRoutes(FakeApi api) {
  api
    ..on('GET', 'branding', branding())
    ..on('GET', 'me', me())
    ..on('GET', 'family/learners', {
      'data': [
        {'id': 'c1', 'name': 'سلمى رامي', 'is_self': false, 'stage': 'classic'},
      ],
      'viewer_stage': 'classic',
    })
    ..on('GET', 'family/lessons', {
      'learner': {'id': 'c1', 'name': 'سلمى رامي'},
      'data': [lesson('l1')],
      'notices': <String>[],
    });
}

/// A student of [stage] (kids, middle, teen or classic), their own learner.
Account fxStudent(String stage) => Account(
  academySlug: 'demo',
  academyNameAr: 'أكاديمية النور',
  academyNameEn: 'Noor Academy',
  userId: 'u-$stage',
  userName: 'يوسف خالد',
  roles: const ['student'],
  token: 'token-$stage',
  stage: stage,
);

/// The family's routes for a student of [stage], who is their own learner.
void fxStudentRoutes(FakeApi api, String stage) {
  familyRoutes(api);
  api.on('GET', 'family/learners', {
    'data': [
      {'id': 'u-$stage', 'name': 'يوسف خالد', 'is_self': true, 'stage': stage},
    ],
    'viewer_stage': stage,
  });
}

/// Steps through frames without waiting for every animation to stop.
Future<void> frames(WidgetTester tester, [int n = 10]) async {
  for (var i = 0; i < n; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

const teacher = Account(
  academySlug: 'demo',
  academyNameAr: 'أكاديمية النور',
  academyNameEn: 'Noor Academy',
  userId: 'u-teacher',
  userName: 'أ. نور الهدى',
  roles: ['teacher'],
  token: 'token-teacher',
);

/// The teacher's week: no lessons, no students.
void teacherRoutes(FakeApi api) {
  api
    ..on('GET', 'branding', branding())
    ..on('GET', 'me', me())
    ..on('GET', 'teacher/lessons', {'from': '2099-10-07', 'to': '2099-10-13', 'count': 0, 'minutes': 0, 'data': <Object>[]})
    ..on('GET', 'teacher/students', {'data': <Object>[]});
}

