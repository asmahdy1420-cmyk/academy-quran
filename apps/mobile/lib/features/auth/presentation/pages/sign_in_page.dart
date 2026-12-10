import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../../../app/theme/app_theme.dart';
import '../../../../core/auth/session_cubit.dart';
import '../../../../core/config.dart';
import '../../../../core/l10n/l10n.dart';
import '../../../../shared/widgets/lms.dart';
import '../bloc/sign_in_cubit.dart';

/// Signing in: the academy, the email and the password, then the authenticator's code when two-step sign-in is on.
/// The language can be changed before signing in.
class SignInPage extends StatefulWidget {
  const SignInPage({super.key});

  @override
  State<SignInPage> createState() => _SignInPageState();
}

class _SignInPageState extends State<SignInPage> {
  final _academy = TextEditingController(text: kDefaultAcademy);
  final _login = TextEditingController();
  final _password = TextEditingController();
  final _code = TextEditingController();
  final _form = GlobalKey<FormState>();
  bool _hidden = true;

  @override
  void dispose() {
    _academy.dispose();
    _login.dispose();
    _password.dispose();
    _code.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_form.currentState?.validate() ?? false)) return;
    FocusScope.of(context).unfocus();
    await context.read<SignInCubit>().signInWithPassword(academy: _academy.text, login: _login.text, password: _password.text);
  }

  Future<void> _submitCode() async {
    if (_code.text.trim().isEmpty) return;
    await context.read<SignInCubit>().completeTwoFactor(_code.text);
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final c = context.colors;
    return Scaffold(
      appBar: AppBar(
        actions: [
          TextButton(
            key: const Key('sign-in-language'),
            onPressed: () => context.read<SessionCubit>().setLocale(context.locale == 'ar' ? 'en' : 'ar'),
            child: Text(context.locale == 'ar' ? 'English' : 'العربية'),
          ),
        ],
      ),
      body: SafeArea(
        child: BlocBuilder<SignInCubit, SignInState>(
          builder: (context, state) => Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: ListView(
                padding: const EdgeInsets.fromLTRB(24, 8, 24, 32),
                children: [
                  Icon(Icons.menu_book_rounded, size: 56, color: c.brand),
                  const Gap(Space.m),
                  Text(
                    productName(context.locale),
                    key: const Key('product-name'),
                    textAlign: TextAlign.center,
                    style: context.text.headlineMedium?.copyWith(color: c.brandText),
                  ),
                  const Gap(Space.xs),
                  Text(l.signInLead, textAlign: TextAlign.center, style: context.text.bodyMedium?.copyWith(color: c.muted)),
                  const Gap(Space.xl),
                  if (state.twoFactor == null) ..._passwordStep(context, state) else ..._codeStep(context, state),
                  if (state.problem != null || state.staffOnly) ...[
                    const Gap(Space.m),
                    Text(
                      state.staffOnly ? l.signInStaffOnly : context.problemText(state.problem!),
                      key: const Key('sign-in-problem'),
                      textAlign: TextAlign.center,
                      style: TextStyle(color: c.dangerInk),
                    ),
                  ],
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  List<Widget> _passwordStep(BuildContext context, SignInState state) {
    final l = context.l10n;
    String? required(String? v) => (v ?? '').trim().isEmpty ? l.signInRequired : null;
    return [
      Form(
        key: _form,
        child: AutofillGroup(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              TextFormField(
                key: const Key('sign-in-academy'),
                controller: _academy,
                decoration: InputDecoration(labelText: l.signInAcademy, helperText: l.signInAcademyHint),
                textInputAction: TextInputAction.next,
                autocorrect: false,
                validator: required,
              ),
              const Gap(Space.m),
              TextFormField(
                key: const Key('sign-in-login'),
                controller: _login,
                decoration: InputDecoration(labelText: l.signInEmail),
                keyboardType: TextInputType.emailAddress,
                textInputAction: TextInputAction.next,
                autofillHints: const [AutofillHints.email, AutofillHints.username],
                autocorrect: false,
                validator: required,
              ),
              const Gap(Space.m),
              TextFormField(
                key: const Key('sign-in-password'),
                controller: _password,
                obscureText: _hidden,
                decoration: InputDecoration(
                  labelText: l.signInPassword,
                  suffixIcon: IconButton(
                    tooltip: _hidden ? l.signInShowPassword : l.signInHidePassword,
                    icon: Icon(_hidden ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                    onPressed: () => setState(() => _hidden = !_hidden),
                  ),
                ),
                autofillHints: const [AutofillHints.password],
                onFieldSubmitted: (_) => _submit(),
                validator: required,
              ),
            ],
          ),
        ),
      ),
      const Gap(Space.l),
      SizedBox(
        height: 52,
        child: PrimaryAction(l.signIn, key: const Key('sign-in-submit'), busy: state.busy, onPressed: _submit),
      ),
    ];
  }

  List<Widget> _codeStep(BuildContext context, SignInState state) {
    final l = context.l10n;
    return [
      Text(l.signInTwoFactorTitle, textAlign: TextAlign.center, style: context.text.titleMedium),
      const Gap(Space.s),
      Text(l.signInTwoFactorLead, textAlign: TextAlign.center, style: context.text.bodyMedium),
      const Gap(Space.m),
      TextField(
        key: const Key('sign-in-code'),
        controller: _code,
        decoration: InputDecoration(labelText: l.signInTwoFactorCode),
        autofillHints: const [AutofillHints.oneTimeCode],
        onSubmitted: (_) => _submitCode(),
      ),
      const Gap(Space.l),
      SizedBox(
        height: 52,
        child: PrimaryAction(l.signIn, busy: state.busy, onPressed: _submitCode),
      ),
      TextButton(onPressed: context.read<SignInCubit>().restart, child: Text(l.signInStartAgain)),
    ];
  }
}
