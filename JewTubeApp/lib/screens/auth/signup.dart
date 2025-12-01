import 'dart:io';

import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/auth_status.dart';
import 'package:jewtubefirestore/core/model/user.dart';
import 'package:jewtubefirestore/core/services/shared_pref_service.dart';
import 'package:jewtubefirestore/core/viewmodels/firebase_auth_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/utils/naviation_services.dart';
import 'package:jewtubefirestore/utils/responsive_ui.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';
import '../../utils/appdata.dart';
import 'local_widgets/custom_shape.dart';
import 'local_widgets/customelevatedbtn.dart';
import 'local_widgets/textformfield.dart';
import 'package:provider/provider.dart';

class SignUpScreen extends StatefulWidget {
  @override
  _SignUpScreenState createState() => _SignUpScreenState();
}

class _SignUpScreenState extends State<SignUpScreen> {
  final GlobalKey<FormState> _formKey = GlobalKey<FormState>();
  final scaffoldKey = GlobalKey<ScaffoldState>();
  final _firstnameController = TextEditingController();
  final _lastnameController = TextEditingController();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  bool? checkBoxValue = false;
  late double _height;
  late double _width;
  late double _pixelRatio;
  late bool _large;
  late bool _medium;
  List<String> selectedLanguages = [];

  @override
  Widget build(BuildContext context) {
    final themeProvider = Provider.of<ThemeProviderViewModel>(context, listen: false);

    _height = MediaQuery.of(context).size.height;
    _width = MediaQuery.of(context).size.width;
    _pixelRatio = MediaQuery.of(context).devicePixelRatio;
    _large = ResponsiveWidget.isScreenLarge(_width, _pixelRatio);
    _medium = ResponsiveWidget.isScreenMedium(_width, _pixelRatio);
    return Material(
      child: Scaffold(
        key: scaffoldKey,
        backgroundColor: themeProvider.isDarkMode
            ? Theme.of(context).scaffoldBackgroundColor
            : Color(0xFFecf0f7),
        body: Container(
          height: _height,
          width: _width,
          margin: EdgeInsets.only(bottom: 5),
          child: SingleChildScrollView(
            child: Column(
              children: <Widget>[
                SizedBox(height: _height * 0.1),
                Text(
                  "SIGN UP",
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontWeight: FontWeight.bold,
                    fontSize: _large ? 60.0 : (_medium ? 30.0 : 30.0),
                  ),
                ),
                SizedBox(height: 12.0),
                signupText(),
                singupFormView(),
                acceptTermsTextRow(),
                SizedBox(height: _height / 35),
                Container(
                  height: _height * 0.06,
                  padding: EdgeInsets.only(
                    left: _width / 12.0,
                    right: _width / 12.0,
                  ),
                  child: CustomElevatedButton(
                    isGradientactive: false,
                    onPressed: () async {
                      if (_formKey.currentState!.validate()) {
                        if (checkBoxValue != null && checkBoxValue == true) {
                          FocusScope.of(context).requestFocus(new FocusNode());
                          // TODO: Replace with API - final database = FirestoreService();
                          final firebaseauth =
                          context.read<FirebaseAuthViewModel>();
                          var user =
                          await firebaseauth.createUserWithEmailAndPassword(
                            _emailController.text.trim(),
                            _passwordController.text.trim(),
                          );
                          if (user == null) {
                            Methods.showSnackbar(context,
                                message: firebaseauth.userAuth.error);
                          } else {
                            // TODO: Create user via API
                            // User is authenticated via Firebase Auth
                            // User profile should be created via API call
                            // For now, navigate to auth route assuming user exists
                            debugPrint('User created via Firebase Auth: ${user.uid}');
                            debugPrint('TODO: Create user profile via API');
                            locator<NavigationService>()
                                .navigateAndReplaceTo(AuthRoute);
                          }
                        } else {
                          Methods.showToast(
                              message: 'Please accept terms and condition');
                        }

                        if (selectedLanguages.isNotEmpty) {
                          SharedPreferencesService.instance.languageFilter =
                              selectedLanguages;
                        }
                      }
                    },
                    title: 'SIGN UP',
                    width: _large ? _width / 4 : (_medium ? _width : _width),
                    fontSize: _large ? 18 : (_medium ? 16 : 14),
                  ),
                ),
                SizedBox(height: _height * 0.03),
                Consumer<FirebaseAuthViewModel>(
                  builder: (context, data, child) {
                    return data.userAuth.authStatus ==
                        AuthStatus.RegistrationInProgress
                        ? Center(
                      child: CircularProgressIndicator(
                        valueColor: new AlwaysStoppedAnimation<Color>(
                          MyColors.primaryColor,
                        ),
                      ),
                    )
                        : Container(height: 0.0);
                  },
                ),
                SizedBox(height: _height * 0.03),
                Padding(
                  padding: EdgeInsets.only(
                      left: _width / 12.0, right: _width / 12.0),
                  child: Row(
                    mainAxisAlignment: Platform.isAndroid
                        ? MainAxisAlignment.center
                        : MainAxisAlignment.spaceEvenly,
                    children: [
                      GestureDetector(
                        onTap: () async {
                          if (checkBoxValue != null && checkBoxValue == true) {
                            try {
                              final authService =
                              Provider.of<FirebaseAuthViewModel>(context,
                                  listen: false);
                              await authService.logInWithGoogle(context, false);
                            } catch (e) {
                              Methods.showToast(message: e.toString());
                            }
                          } else {
                            Methods.showToast(
                                message: 'Please accept terms and condition');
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
                                width: 2), // Set border width
                            borderRadius:
                            BorderRadius.all(Radius.circular(10.0)),
                          ),
                          child: Image.asset('assets/google.png'),
                        ),
                      ),
                      Visibility(
                        visible: !Platform.isAndroid,
                        child: GestureDetector(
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
                                  width: 2), // Set border width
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
                signInTextRow(),
                // space from bottom
                SizedBox(height: 16),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget singupFormView() {
    return Container(
      margin: EdgeInsets.only(
          left: _width / 12.0, right: _width / 12.0, top: _height / 20.0),
      child: Form(
        key: _formKey,
        child: Column(
          children: <Widget>[
            firstNameTextFormField(),
            SizedBox(height: _height / 60.0),
            lastNameTextFormField(),
            SizedBox(height: _height / 60.0),
            languagesDropDown(),
            SizedBox(height: _height / 60.0),
            emailTextFormField(),
            SizedBox(height: _height / 60.0),
            passwordTextFormField(),
          ],
        ),
      ),
    );
  }

  Widget firstNameTextFormField() {
    return CustomTextField(
      textEditingController: _firstnameController,
      keyboardType: TextInputType.name,
      icon: Icons.account_box,
      hint: "First name",
    );
  }

  Widget lastNameTextFormField() {
    return CustomTextField(
      textEditingController: _lastnameController,
      keyboardType: TextInputType.name,
      icon: Icons.account_box,
      hint: "Last name",
    );
  }

  Widget emailTextFormField() {
    return CustomTextField(
      textEditingController: _emailController,
      keyboardType: TextInputType.emailAddress,
      icon: Icons.email,
      hint: "Email",
    );
  }

  Widget passwordTextFormField() {
    return CustomTextField(
      textEditingController: _passwordController,
      keyboardType: TextInputType.text,
      obscureText: true,
      icon: Icons.lock,
      hint: "Password",
    );
  }

  Widget acceptTermsTextRow() {
    return Container(
      margin: EdgeInsets.only(
          left: _width / 20.0, right: _width / 12.0, top: _height / 100.0),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.start,
        children: <Widget>[
          Checkbox(
            activeColor: MyColors.primaryColor,
            value: checkBoxValue,
            onChanged: (bool? newValue) {
              checkBoxValue = newValue;
              setState(() {});
            },
          ),
          Text(
            "I accept all terms and conditions",
            style: TextStyle(
              fontWeight: FontWeight.w400,
              fontSize: _large ? 12 : (_medium ? 11 : 10),
            ),
          ),
        ],
      ),
    );
  }

  Widget signupText() {
    return Container(
      margin: EdgeInsets.only(left: _width / 15.0, right: _width / 15.0),
      child: Column(
        children: [
          Text(
            "Register to continue",
            maxLines: 2,
            textAlign: TextAlign.center,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontWeight: FontWeight.w400,
              fontSize: _large ? 30 : (_medium ? 22 : 22),
            ),
          ),
          SizedBox(
            height: 4.0,
          ),
          Text(
            "with JewTube!",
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

  Widget signInTextRow() {
    return Container(
      margin: EdgeInsets.only(top: _height / 20.0),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: <Widget>[
          Text(
            "Already have an account?",
            style: TextStyle(
              fontWeight: FontWeight.w400,
              fontSize: _large ? 14 : (_medium ? 12 : 10),
            ),
          ),
          SizedBox(width: 5),
          GestureDetector(
            onTap: () {
              Navigator.pop(context);
            },
            child: Text(
              "Sign in",
              style: TextStyle(
                fontWeight: FontWeight.w800,
                color: Colors.blue,
                fontSize: _large ? 19 : (_medium ? 13 : 12),
              ),
            ),
          )
        ],
      ),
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
}