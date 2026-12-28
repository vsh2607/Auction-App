import 'package:flutter_test/flutter_test.dart';
import 'package:frontend_flutter/main.dart';
import 'package:frontend_flutter/presentations/auth/login_page.dart';
import 'package:frontend_flutter/presentations/splash_screen_page.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  testWidgets('A signed-out user moves from splash to login', (tester) async {
    SharedPreferences.setMockInitialValues({});
    await tester.pumpWidget(const MyApp());
    expect(find.byType(SplashScreenPage), findsOneWidget);

    await tester.pump(const Duration(seconds: 4));
    await tester.pumpAndSettle();
    expect(find.byType(LoginPage), findsOneWidget);
  });
}
