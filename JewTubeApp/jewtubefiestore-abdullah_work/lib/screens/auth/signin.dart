import 'dart:io';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/auth_status.dart';
import 'package:jewtubefirestore/core/services/shared_pref_service.dart';
import 'package:jewtubefirestore/core/viewmodels/firebase_auth_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
import 'package:jewtubefirestore/screens/auth/local_widgets/welcomtext.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/utils/naviation_services.dart';
import 'package:jewtubefirestore/utils/responsive_ui.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/CustomAlertDialog.dart';
import 'package:provider/provider.dart';
import 'local_widgets/customelevatedbtn.dart';
import 'local_widgets/textformfield.dart';

class SignInPage extends StatefulWidget {
  final bool disableBackButton;
  SignInPage({this.disableBackButton = false, Key? key}) : super(key: key);

  @override
  State<SignInPage> createState() => _SignInPageState();
}

class _SignInPageState extends State<SignInPage> {
  late double _height;
  late double _width;
  late double _pixelRatio;
  late bool _large;
  late bool _medium;
  TextEditingController emailController = TextEditingController();
  TextEditingController passwordController = TextEditingController();
  GlobalKey<FormState> _key = GlobalKey();

  List<String> selectedLanguages = [];

  @override
  Widget build(BuildContext context) {
    final themeProvider =
    Provider.of<ThemeProviderViewModel>(context, listen: false);

    _height = MediaQuery.of(context).size.height;
    _width = MediaQuery.of(context).size.width;
    _pixelRatio = MediaQuery.of(context).devicePixelRatio;
    _large = ResponsiveWidget.isScreenLarge(_width, _pixelRatio);
    _medium = ResponsiveWidget.isScreenMedium(_width, _pixelRatio);

    return Material(
      color: themeProvider.isDarkMode
          ? Theme.of(context).scaffoldBackgroundColor
          : Color(0xFFecf0f7),
      child: Container(
        height: _height,
        width: _width,
        padding: EdgeInsets.only(bottom: 5),
        child: SingleChildScrollView(
          child: Column(
            children: <Widget>[
              SizedBox(height: _height * 0.1),

              WelcomeTxt(
                height: _height,
                width: _width,
                fontSize: _large ? 60.0 : (_medium ? 30.0 : 30.0),
              ),
              SizedBox(height: 12.0),
              signInTextRow(),
              emailAndPasswordForms(),
              SizedBox(height: _height / 40.0),

              Row(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  Container(
                    width: _width * 0.5,
                    padding: EdgeInsets.only(right: _width / 12.0),
                    child: GestureDetector(
                      onTap: () async {
                        if (emailController.text.isEmpty) {
                          Methods.showToast(
                              message: 'Email address field is required.');
                          return;
                        } else if (!emailController.text.contains('@')) {
                          Methods.showToast(
                              message: 'Please provide correct email address.');
                          return;
                        }
                        Methods.showAlertDialog(
                          context: context,
                          dialog: CustomAlertDialog2(
                            title: 'Are you sure you want change password?',
                            content:
                            'Press send and visit your Email address to set new password.',
                            onConfirmClick: () async {
                              Navigator.pop(context);
                              await FirebaseAuth.instance
                                  .sendPasswordResetEmail(
                                  email: emailController.text);
                            },
                          ),
                        );

                        print('called');
                      },
                      child: Text(
                        "Recovery Password",
                        textAlign: TextAlign.end,
                        style: TextStyle(
                          fontWeight: FontWeight.w600,
                          color: !themeProvider.isDarkMode
                              ? Colors.black.withOpacity(0.6)
                              : Colors.white,
                          fontSize: _large ? 15 : (_medium ? 13 : 12),
                        ),
                      ),
                    ),
                  ),
                ],
              ),

              SizedBox(height: _height / 25.0),
              Container(
                height: _height * 0.06,
                padding: EdgeInsets.only(
                  left: _width / 12.0,
                  right: _width / 12.0,
                ),
                child: CustomElevatedButton(
                  isGradientactive: false,
                  onPressed: () async {
                    try {
                      final authService = Provider.of<FirebaseAuthViewModel>(
                          context,
                          listen: false);
                      bool result =
                      await authService.signInWithEmailAndPassword(
                        emailController.text.trim(),
                        passwordController.text.trim(),
                      );
                      if (result)
                        locator<NavigationService>()
                            .navigateAndReplaceTo(AuthRoute);
                      if (!result) {
                        String? message = authService.userAuth.error;
                        print('message: ' + message.toString());
                        Methods.showToast(message: message ?? '');
                      }
                    } catch (e) {
                      Methods.showToast(message: e.toString());
                    }

                    if (selectedLanguages.isNotEmpty) {
                      SharedPreferencesService.instance.languageFilter =
                          selectedLanguages;
                    }
                  },
                  title: 'Sign In',
                  width: _large ? _width / 4 : (_medium ? _width : _width),
                  fontSize: _large ? 18 : (_medium ? 16 : 14),
                ),
              ),
              SizedBox(height: _height * 0.05),
              Padding(
                padding: EdgeInsets.only(
                  left: _width / 12.0,
                  right: _width / 12.0,
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    Expanded(
                      child: SizedBox(
                        height: 1,
                        child: Container(
                          decoration: BoxDecoration(
                            gradient: LinearGradient(
                              colors: [
                                Color(0xFFecf0f7),
                                Color(0xFFecf0f7),
                                Colors.black.withOpacity(0.4),
                                Colors.black.withOpacity(0.4),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ),
                    SizedBox(width: 16.0),
                    Text(
                      "Or continue with",
                      style: TextStyle(
                        fontWeight: FontWeight.w600,
                        color: !themeProvider.isDarkMode
                            ? Colors.black.withOpacity(0.6)
                            : Colors.white,
                        fontSize: _large ? 15 : (_medium ? 13 : 12),
                      ),
                    ),
                    SizedBox(width: 16.0),
                    Expanded(
                      child: SizedBox(
                        height: 1,
                        child: Container(
                          decoration: BoxDecoration(
                              gradient: LinearGradient(
                                begin: Alignment.centerRight,
                                end: Alignment.centerLeft,
                                colors: [
                                  Color(0xFFecf0f7),
                                  Color(0xFFecf0f7),
                                  Colors.black.withOpacity(0.4),
                                  Colors.black.withOpacity(0.4),
                                ],
                              )),
                        ),
                      ),
                    ),
                  ],
                ),
              ),

              SizedBox(height: _height * 0.03),

              //login in progress widget
              Consumer<FirebaseAuthViewModel>(
                builder: (context, data, child) {
                  return data.userAuth.authStatus == AuthStatus.LogingInProgress
                      ? Center(
                    child: CircularProgressIndicator(
                      valueColor: AlwaysStoppedAnimation<Color>(
                          MyColors.primaryColor),
                    ),
                  )
                      : Container(height: 0.0);
                },
              ),

              SizedBox(height: _height * 0.03),

              Padding(
                padding: EdgeInsets.only(
                  left: _width / 12.0,
                  right: _width / 12.0,
                ),
                child: Row(
                  mainAxisAlignment: !kIsWeb && Platform.isAndroid
                      ? MainAxisAlignment.center
                      : MainAxisAlignment.spaceEvenly,
                  children: [
                    GestureDetector(
                      onTap: () async {
                        try {
                          final authService =
                          Provider.of<FirebaseAuthViewModel>(context,
                              listen: false);
                          await authService.logInWithGoogle(context, true);
                        } catch (e) {
                          Methods.showToast(message: e.toString());
                        }
                      },
                      child: Container(
                        width: 70,
                        height: 50,
                        padding: EdgeInsets.all(4),
                        alignment: Alignment.center,
                        decoration: BoxDecoration(
                          color: Colors.transparent,
                          border: Border.all(
                            color: Colors.white
                                .withOpacity(0.7), // Set border color
                            width: 2,
                          ), // Set border width
                          borderRadius: BorderRadius.all(Radius.circular(10.0)),
                        ),
                        child: Image.asset('assets/google.png'),
                      ),
                    ),
                    Visibility(
                      visible: !kIsWeb && !Platform.isAndroid,
                      child: GestureDetector(
                        onTap: () async {
                          try {
                            final authService =
                            Provider.of<FirebaseAuthViewModel>(context,
                                listen: false);
                            await authService.loginWithApple();
                          } catch (e) {
                            Methods.showToast(message: e.toString());
                          }
                        },
                        child: Container(
                          width: 70,
                          height: 50,
                          padding: EdgeInsets.all(4),
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: Colors.transparent,
                            border: Border.all(
                              color: Colors.white
                                  .withOpacity(0.7), // Set border color
                              width: 2,
                            ), // Set border width
                            borderRadius:
                            BorderRadius.all(Radius.circular(10.0)),
                          ),
                          child: Icon(
                            Icons.apple,
                            color: themeProvider.isDarkMode
                                ? Colors.white
                                : Colors.black,
                            size: 35,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              SizedBox(height: _height * 0.03),
              signUpTextRow(),
            ],
          ),
        ),
      ),
    );
  }

  Widget signInTextRow() {
    return Container(
      margin: EdgeInsets.only(left: _width / 15.0, right: _width / 15.0),
      child: Column(
        children: [
          Text(
            "Welcome back you've",
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontWeight: FontWeight.w400,
              fontSize: _large ? 30 : (_medium ? 22 : 22),
            ),
          ),
          SizedBox(height: 4.0),
          Text(
            "been missed!",
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontWeight: FontWeight.w400,
              fontSize: _large ? 20 : (_medium ? 22 : 22),
            ),
          ),
        ],
      ),
    );
  }

  Widget emailAndPasswordForms() {
    return Container(
      margin: EdgeInsets.only(
          left: _width / 12.0, right: _width / 12.0, top: _height / 15.0),
      child: Form(
        key: _key,
        child: Column(
          children: <Widget>[
            emailTextFormField(),
            SizedBox(height: _height / 40.0),
            passwordTextFormField(),
            SizedBox(height: _height / 40.0),
            languagesDropDown(),
            SizedBox(height: _height / 40.0),
            languagesSelectedView(),
          ],
        ),
      ),
    );
  }

  Widget emailTextFormField() {
    return CustomTextField(
      keyboardType: TextInputType.emailAddress,
      textEditingController: emailController,
      icon: Icons.email,
      hint: "Email ID",
    );
  }

  Widget passwordTextFormField() {
    return CustomTextField(
      keyboardType: TextInputType.emailAddress,
      textEditingController: passwordController,
      icon: Icons.lock,
      obscureText: true,
      hint: "Password",
    );
  }

  Widget languagesDropDown() {
    return Container(
      alignment: Alignment.centerLeft,
      margin: EdgeInsets.only(left: 10, right: 10),
      child: DropdownButtonFormField<String>(
        decoration: InputDecoration(
          hintText: 'Filter videos by language',
          border: OutlineInputBorder(),
        ),
        value: null,
        onChanged: (value) {
          if (value != null && !selectedLanguages.contains(value)) {
            setState(() {
              selectedLanguages.add(value);
            });
          }
        },
        items: AppData.listOfLanguagesHomePage
            .map<DropdownMenuItem<String>>((String value) {
          return DropdownMenuItem<String>(
            value: value,
            child: Text(value),
          );
        }).toList(),
      ),
    );
  }

  Widget languagesSelectedView() {
    return Wrap(
      spacing: 8.0,
      children: selectedLanguages.map((language) {
        return Chip(
          label: Text(language),
          onDeleted: () {
            setState(() {
              selectedLanguages.remove(language);
            });
          },
        );
      }).toList(),
    );
  }

  Widget signUpTextRow() {
    return Container(
      margin: EdgeInsets.only(top: _height / 100.0),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: <Widget>[
          Text(
            "Don't have an account?",
            style: TextStyle(
                fontWeight: FontWeight.w400,
                fontSize: _large ? 14 : (_medium ? 12 : 10)),
          ),
          SizedBox(
            width: 5,
          ),
          GestureDetector(
            onTap: () {
              locator<NavigationService>().navigateTo(SignupRoute);
            },
            child: Text(
              "Register now",
              style: TextStyle(
                  fontWeight: FontWeight.w800,
                  color: Colors.blue,
                  fontSize: _large ? 19 : (_medium ? 13 : 12)),
            ),
          )
        ],
      ),
    );
  }
}
