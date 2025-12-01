import 'package:flutter/material.dart';

class CustomTextField2 extends StatelessWidget {
  final String hint;
  final TextEditingController textEditingController;
  final TextInputType keyboardType;
  final String? Function(String?)? validator;

  CustomTextField2({
    required this.hint,
    required this.textEditingController,
    required this.keyboardType,
    required this.validator,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(left: 12, right: 30),
      child: TextFormField(
        controller: textEditingController,
        validator: validator,
        keyboardType: keyboardType,
        cursorColor: Colors.orange[200],
        maxLines: 3,
        decoration: InputDecoration(
          contentPadding: EdgeInsets.all(18.0),
          // suffix: Icon(icon, color: Colors.orange[200], size: 20),
          hintText: hint,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(15.0),
            borderSide: const BorderSide(color: Colors.grey, width: 0.0),
          ),
        ),
      ),
    );
  }
}
