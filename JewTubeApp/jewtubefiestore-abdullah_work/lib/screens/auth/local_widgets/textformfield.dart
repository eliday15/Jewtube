import 'package:flutter/material.dart';
import 'package:jewtubefirestore/utils/responsive_ui.dart';

class CustomTextField extends StatelessWidget {
  final String hint;
  final TextEditingController textEditingController;
  final TextInputType keyboardType;
  final bool obscureText;
  final IconData icon;
  late final double _width;
  late final double _pixelRatio;
  late final bool large;
  late final bool medium;

  CustomTextField({
    required this.hint,
    required this.textEditingController,
    required this.keyboardType,
    required this.icon,
    this.obscureText = false,
  });

  @override
  Widget build(BuildContext context) {
    _width = MediaQuery.of(context).size.width;
    _pixelRatio = MediaQuery.of(context).devicePixelRatio;
    large = ResponsiveWidget.isScreenLarge(_width, _pixelRatio);
    medium = ResponsiveWidget.isScreenMedium(_width, _pixelRatio);
    return Material(
      borderRadius: BorderRadius.circular(15.0),
      // elevation: large ? 12 : (medium ? 10 : 8),

      child: TextFormField(
        controller: textEditingController,
        validator: (text) {
          if (text == null || text.isEmpty) {
            return "This field can't be empty";
          }
          return null;
        },
        keyboardType: keyboardType,
        obscureText: obscureText,
        cursorColor: Colors.orange[200],
        decoration: InputDecoration(
          contentPadding: EdgeInsets.all(18.0),
          // prefixIcon: Icon(icon, color: Colors.orange[200], size: 20),
          suffix: Icon(icon, color: Colors.orange[200], size: 20),
          hintText: hint,
          border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(15.0),
              borderSide: BorderSide.none),
        ),
      ),
    );
  }
}
