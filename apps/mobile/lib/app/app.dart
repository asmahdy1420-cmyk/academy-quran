import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:go_router/go_router.dart';

import '../core/auth/session_cubit.dart';
import '../core/config.dart';
import '../core/l10n/l10n.dart';
import '../core/time/clock_style.dart';
import '../features/auth/presentation/bloc/sign_in_cubit.dart';
import '../shared/motion/juice.dart';
import 'di/services.dart';
import 'router/router.dart';
import 'theme/app_theme.dart';

/// The app: the open account picks the look (teacher, guardian, or a student's stage), the language (Arabic by
/// default, right to left; English available) and how a clock is written. The colours and type are the
/// product's own, whatever the academy.
class AcademyApp extends StatefulWidget {
  const AcademyApp({required this.services, required this.session, super.key});

  final Services services;
  final SessionCubit session;

  @override
  State<AcademyApp> createState() => _AcademyAppState();
}

class _AcademyAppState extends State<AcademyApp> {
  late final GoRouter _router = buildRouter(widget.session);
  final _messenger = GlobalKey<ScaffoldMessengerState>();
  late final StreamSubscription<SessionState> _sub;

  /// The live socket follows the open account, and only while the app is in front.
  late final AppLifecycleListener _life = AppLifecycleListener(
    onResume: () => unawaited(widget.services.live.foreground(true)),
    onPause: () => unawaited(widget.services.live.foreground(false)),
  );

  @override
  void initState() {
    super.initState();
    _life;
    _sub = widget.session.stream.listen(_follow);
    _follow(widget.session.state);
  }

  void _follow(SessionState state) =>
      unawaited(widget.services.live.follow(state.status == SessionStatus.signedIn ? state.current?.id : null));

  @override
  void dispose() {
    _life.dispose();
    // No socket or timer outlives the app (or a test).
    unawaited(widget.services.live.follow(null));
    unawaited(_sub.cancel());
    _router.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => widget.services.provide(
    child: MultiBlocProvider(
      providers: [
        BlocProvider.value(value: widget.session),
        BlocProvider(create: (_) => SignInCubit(widget.services.auth, widget.session)),
      ],
      child: BlocConsumer<SessionCubit, SessionState>(
        listenWhen: (a, b) => b.notice != null && a.notice != b.notice || a.sounds != b.sounds,
        listener: (context, state) {
          Juice.sounds = state.sounds;
          if (state.notice == null) return;
          final l = lookupAppLocalizations(Locale(state.locale));
          final text = switch (state.notice!) {
            SessionNotice.expired => l.noticeExpired,
            SessionNotice.signedOut => l.noticeSignedOut,
          };
          _messenger.currentState?.showSnackBar(SnackBar(content: Text(text)));
          context.read<SessionCubit>().noticeShown();
        },
        buildWhen: (a, b) => a.locale != b.locale || a.stage != b.stage || a.timeFormat != b.timeFormat,
        builder: (context, state) {
          // Set here rather than in the listener: the first build (and a test's new app) takes it too.
          ClockStyle.format = state.timeFormat;
          final use24 = ClockStyle.use24;
          return MaterialApp.router(
            title: productName(state.locale),
            debugShowCheckedModeBanner: false,
            scaffoldMessengerKey: _messenger,
            theme: buildTheme(state.stage, state.locale),
            locale: Locale(state.locale),
            supportedLocales: AppLocalizations.supportedLocales,
            localizationsDelegates: [
              AppLocalizations.delegate,
              GlobalMaterialLocalizations.delegate,
              GlobalWidgetsLocalizations.delegate,
              GlobalCupertinoLocalizations.delegate,
              _ClockWay(state.timeFormat),
            ],
            // Flutter's own time pickers and TimeOfDay.format write the same way.
            builder: (context, child) => MediaQuery(
              data: MediaQuery.of(context).copyWith(alwaysUse24HourFormat: use24),
              child: child ?? const SizedBox.shrink(),
            ),
            routerConfig: _router,
          );
        },
      ),
    ),
  );
}

/// Clocks are written from [ClockStyle], not read from the widget tree, so a change of the way reloads the app's
/// localizations, as a change of language does.
class _ClockWay extends LocalizationsDelegate<TimeFormat> {
  const _ClockWay(this.format);

  final TimeFormat format;

  @override
  bool isSupported(Locale locale) => true;

  @override
  Future<TimeFormat> load(Locale locale) => SynchronousFuture(format);

  @override
  bool shouldReload(_ClockWay old) => old.format != format;
}
