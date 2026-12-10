import 'package:equatable/equatable.dart';

import '../../../core/auth/account.dart';

/// A sign-in waiting on the authenticator app's code (two-step sign-in is on for that account): the token from
/// the API and the academy it is in.
class TwoFactorStep extends Equatable {
  const TwoFactorStep({required this.token, required this.academySlug});

  final String token;
  final String academySlug;

  @override
  List<Object?> get props => [token, academySlug];
}

/// The account a token response opens (`{token, expires_at, user}`).
Account accountFromToken(Map<String, dynamic> json) {
  final user = json['user'] as Map<String, dynamic>;
  final academy = user['academy'] as Map<String, dynamic>? ?? const {};
  final expires = json['expires_at'];
  final expiresAt = switch (expires) {
    final Map<String, dynamic> t => DateTime.tryParse(t['utc'] as String? ?? ''),
    final String s => DateTime.tryParse(s),
    _ => null,
  };
  return Account(
    academySlug: academy['slug'] as String? ?? '',
    academyNameAr: academy['name_ar'] as String? ?? '',
    academyNameEn: academy['name_en'] as String? ?? '',
    userId: '${user['id']}',
    userName: user['name'] as String? ?? '',
    roles: (user['roles'] as List<dynamic>? ?? const []).map((r) => '$r').toList(),
    token: json['token'] as String,
    expiresAt: expiresAt,
  );
}
