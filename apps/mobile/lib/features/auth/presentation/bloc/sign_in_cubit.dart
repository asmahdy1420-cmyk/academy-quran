import 'package:equatable/equatable.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../../../core/auth/account.dart';
import '../../../../core/auth/session_cubit.dart';
import '../../../../core/network/api_problem.dart';
import '../../data/auth_repository.dart';
import '../../domain/sign_in_models.dart';

class SignInState extends Equatable {
  const SignInState({this.twoFactor, this.busy = false, this.problem, this.staffOnly = false});

  /// A sign-in waiting on the authenticator app's code.
  final TwoFactorStep? twoFactor;
  final bool busy;
  final ApiProblem? problem;

  /// The account has no student, guardian or teacher role: it works on the website only.
  final bool staffOnly;

  SignInState copyWith({TwoFactorStep? Function()? twoFactor, bool? busy, ApiProblem? Function()? problem, bool? staffOnly}) => SignInState(
    twoFactor: twoFactor != null ? twoFactor() : this.twoFactor,
    busy: busy ?? this.busy,
    problem: problem != null ? problem() : this.problem,
    staffOnly: staffOnly ?? this.staffOnly,
  );

  @override
  List<Object?> get props => [twoFactor, busy, problem, staffOnly];
}

/// Signing in with the academy, an email and a password; an account with two-step sign-in stops on
/// [SignInState.twoFactor] for the authenticator's code ([completeTwoFactor] goes on from there).
class SignInCubit extends Cubit<SignInState> {
  SignInCubit(this._repo, this._session) : super(const SignInState());

  final AuthRepository _repo;
  final SessionCubit _session;

  Future<bool> signInWithPassword({required String academy, required String login, required String password}) => _run(() async {
    final slug = academy.trim().toLowerCase();
    try {
      await _keep(await _repo.signInWithPassword(academy: slug, login: login.trim(), password: password));
    } on ApiProblem catch (problem) {
      final token = problem.twoFactorToken;
      if (token == null) rethrow;
      emit(state.copyWith(twoFactor: () => TwoFactorStep(token: token, academySlug: slug)));
    }
  });

  /// The authenticator's code (or a recovery code) for the sign-in waiting on it.
  Future<bool> completeTwoFactor(String code) {
    final step = state.twoFactor;
    if (step == null) return Future.value(false);
    return _run(() async => _keep(await _repo.completeTwoFactor(step, code.trim())));
  }

  Future<void> _keep(Account account) async {
    if (!account.hasAppArea) {
      emit(const SignInState(staffOnly: true));
      return;
    }
    await _session.add(account);
    emit(const SignInState());
  }

  void restart() => emit(const SignInState());

  Future<bool> _run(Future<void> Function() step) async {
    if (state.busy) return false;
    emit(state.copyWith(busy: true, problem: () => null, staffOnly: false));
    try {
      await step();
      emit(state.copyWith(busy: false));
      return true;
    } on ApiProblem catch (problem) {
      emit(state.copyWith(busy: false, problem: () => problem));
      return false;
    }
  }
}
