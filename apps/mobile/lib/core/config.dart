/// The product's name while the brand may still change: one constant, overridable at build time with
/// `--dart-define=PRODUCT_NAME=…` (and `PRODUCT_NAME_AR` for the Arabic name).
const kProductName = String.fromEnvironment('PRODUCT_NAME', defaultValue: 'Rattil');

/// The product's name in Arabic.
const kProductNameAr = String.fromEnvironment('PRODUCT_NAME_AR', defaultValue: 'رتّل');

/// The product's name in [locale] (ar or en).
String productName(String locale) => locale == 'ar' ? kProductNameAr : kProductName;

/// The academy the sign-in form starts with (`--dart-define=ACADEMY=demo`); empty asks for it.
const kDefaultAcademy = String.fromEnvironment('ACADEMY');

/// Where the app finds the API. One build serves every academy: the academy comes from the signed-in account
/// (sent as `X-Academy`).
///
/// Set at build time: `--dart-define=API_BASE=https://api.example.com/api` (the API's root; the app speaks `v1`).
class AppConfig {
  const AppConfig({required this.apiBaseUrl});

  factory AppConfig.fromEnvironment() => AppConfig(apiBaseUrl: versioned(const String.fromEnvironment('API_BASE', defaultValue: 'http://localhost:8100/api')));

  /// [root] (`…/api`) with the version the app speaks (`…/api/v1`); a root that already names it is kept.
  static String versioned(String root) {
    final base = root.endsWith('/') ? root.substring(0, root.length - 1) : root;
    return base.endsWith('/v1') ? base : '$base/v1';
  }

  /// The base every path is joined to (`…/api/v1`).
  final String apiBaseUrl;
}
