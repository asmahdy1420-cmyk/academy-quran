import '../../../core/auth/account.dart';
import '../../../core/device.dart';
import '../../../core/network/api_client.dart';
import '../domain/sign_in_models.dart';

/// Signing in with a password in one academy (the academy goes as `X-Academy`), and the second step when the
/// account has two-step sign-in on.
class AuthRepository {
  AuthRepository(this._api);

  final ApiClient _api;

  Future<Account> signInWithPassword({required String academy, required String login, required String password}) async => accountFromToken(
    await _api.post(
      'auth/login',
      anonymous: true,
      academy: academy,
      body: {'login': login, 'password': password, 'device_name': deviceName()},
    ),
  );

  /// The second step: the code the authenticator app shows now, or a recovery code.
  Future<Account> completeTwoFactor(TwoFactorStep step, String code) async => accountFromToken(
    await _api.post(
      'auth/two-factor',
      anonymous: true,
      academy: step.academySlug,
      body: {'two_factor_token': step.token, 'code': code, 'device_name': deviceName()},
    ),
  );
}
