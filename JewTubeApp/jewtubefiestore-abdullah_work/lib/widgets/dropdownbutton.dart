import 'package:flutter/material.dart';

class DropDownButton extends StatelessWidget {
  final String? value;
  final Function(String?)? onChanged;
  const DropDownButton({this.value, this.onChanged, Key? key})
      : super(key: key);

  Widget build(BuildContext context) {
    return DropdownButton<String>(
      value: value,
      icon: Icon(Icons.more_vert),
      iconSize: 24,
      underline: Container(width: 0.0),
      onChanged: onChanged,
      items: <String>['Remove'].map<DropdownMenuItem<String>>((String value) {
        return DropdownMenuItem<String>(value: value, child: Text(value));
      }).toList(),
    );
  }
}
