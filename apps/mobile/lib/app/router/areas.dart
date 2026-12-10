import '../../core/auth/session_cubit.dart';

/// The two areas of the app: the family's (students and guardians) and the teacher's. A teacher who is also a
/// guardian opens the teacher's.
enum Area {
  family('/family/', '/family/hifz'),
  teacher('/teach/', '/teach/lessons');

  const Area(this.prefix, this.home);

  /// Every place in the area starts with it.
  final String prefix;

  /// Where the area opens.
  final String home;

  static Area of(SessionState s) => s.current?.isTeacher ?? false ? Area.teacher : Area.family;
}
