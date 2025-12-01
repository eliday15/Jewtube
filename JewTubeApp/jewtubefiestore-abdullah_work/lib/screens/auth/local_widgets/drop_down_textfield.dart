import 'package:flutter/material.dart';
import 'package:jewtubefirestore/utils/appdata.dart';

class DropDownTextField extends StatelessWidget {
  final String hint;
  final String? selectedValue;
  final void Function(String?)? onChanged;

  DropDownTextField({
    required this.hint,
    this.selectedValue,
    this.onChanged,
  });

  @override
  Widget build(BuildContext context) {
    return Material(
      borderRadius: BorderRadius.circular(15.0),
      // elevation: large ? 12 : (medium ? 10 : 8),

      child: DropdownButtonFormField<String>(
        value: selectedValue,
        onChanged: onChanged,
        validator: (value) {
          if (value == null || value.isEmpty) {
            return "This field can't be empty";
          }
          return null;
        },
        decoration: InputDecoration(
          contentPadding: EdgeInsets.all(18.0),
          // suffixIcon: Icon(icon, color: Colors.orange[200], size: 20),
          hintText: hint,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(15.0),
            borderSide: BorderSide.none,
          ),
        ),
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
}
