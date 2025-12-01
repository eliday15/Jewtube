class FormValidation {
  static String? checkEmpty(String? value) {
    if (value == null || value.isEmpty) {
      return "This field can't be empty";
    }
    return null;
  }

  static String? validateForMinimumNumberLimit(String? value,
      {int limit = 50}) {
    if (value == null || value.length < limit) {
      return 'This field must not be less than $limit characters';
    }

    return null;
  }

  static String? isNumber(String? s) {
    if (s == null) {
      return 'Please enter number';
    }
    s = s.replaceAll("-", "");
    return double.tryParse(s) != null ? null : 'Please enter number';
  }

  static String? validateEmail(String? value) {
    Pattern pattern =
        r'^(([^<>()[\]\\.,;:\s@\"]+(\.[^<>()[\]\\.,;:\s@\"]+)*)|(\".+\"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$';
    RegExp regex = RegExp(pattern.toString());
    if (value != null && !regex.hasMatch(value.trim())) {
      return 'Enter Valid Email';
    } else {
      return null;
    }
  }

  static String? validatePhoneNumber(String? value) {
    String patttern = r'(^(?:[+0]9)?[0-9]{10,12}$)';
    RegExp regExp = RegExp(patttern);
    if (value == null || value.isEmpty) {
      return null;
    } else if (!regExp.hasMatch(value)) {
      return 'Please enter valid mobile number';
    }
    return null;
  }

  static String? validateSSN(String? value) {
    String patttern = r'^[12][0-9]*$';
    RegExp regExp = RegExp(patttern);
    if (value == null || value.isEmpty) {
      return null;
    } else if (!regExp.hasMatch(value)) {
      return 'Please enter valid mobile number';
    }
    return null;
  }

  static String? validatePassword(String? value) {
    String missings = "";
    if (value!.length < 8) {
      missings += "Password has at least 8 characters\n";
    }

    if (!RegExp("(?=.*[A-Za-z])").hasMatch(value)) {
      missings += "Password must contain at least one letter\n";
    }
    if (!RegExp((r'\d')).hasMatch(value)) {
      missings += "Password must contain at least one digit\n";
    }
    if (!RegExp((r'\W')).hasMatch(value)) {
      missings += "Password must contain at least one symbol\n";
    }
    if (missings != "") {
      return missings;
    }

    return null;
  }

  static String? confirmPasswordValidation(
      String password, String confirmPassword) {
    if (password != confirmPassword) {
      return "Password doesn't match";
    }

    return null;
  }
}
