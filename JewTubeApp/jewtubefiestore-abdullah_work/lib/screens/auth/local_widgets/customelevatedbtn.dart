import 'package:flutter/material.dart';

class CustomElevatedButton extends StatelessWidget {
  final title;
  final onPressed;
  final double width;
  final double fontSize;
  final bool? isGradientactive;

  const CustomElevatedButton({
    @required this.title,
    @required this.onPressed,
    this.width = 4.0,
    this.fontSize = 17.0,
    this.isGradientactive = true,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return ElevatedButton(
      onPressed: onPressed,
      style: ElevatedButton.styleFrom(
        padding: EdgeInsets.all(0.0),
        shape: new RoundedRectangleBorder(
          borderRadius: new BorderRadius.circular(10.0),
        ),
      ),
      child: Container(
        alignment: Alignment.center,
        width: width,
        decoration: BoxDecoration(
          color: (isGradientactive == null || isGradientactive == true)
              ? null
              : Colors.red.shade600,
          borderRadius: BorderRadius.all(Radius.circular(10.0)),
          gradient: (isGradientactive == null || isGradientactive == false)
              ? null
              : LinearGradient(
                  colors: <Color>[Colors.orange.shade200, Colors.pinkAccent],
                ),
        ),
        padding: const EdgeInsets.all(12.0),
        child: Text(
          title,
          style: TextStyle(
              fontSize: fontSize,
              color: Theme.of(context).buttonTheme.colorScheme?.onPrimary),
        ),
      ),
    );
  }
}

class CustomSocialSigninElevatedButton extends StatelessWidget {
  final title;
  final onPressed;
  final double width;
  final double fontSize;
  final IconData? icon;

  const CustomSocialSigninElevatedButton({
    @required this.title,
    @required this.onPressed,
    this.width = 4.0,
    this.fontSize = 17.0,
    this.icon,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return ElevatedButton(
      onPressed: onPressed,
      style: ElevatedButton.styleFrom(
        padding: EdgeInsets.all(0.0),
        shape: new RoundedRectangleBorder(
          borderRadius: new BorderRadius.circular(10.0),
        ),
      ),
      child: Container(
        alignment: Alignment.center,
        width: width,
        decoration: BoxDecoration(
          borderRadius: BorderRadius.all(Radius.circular(10.0)),
          gradient: LinearGradient(
            colors: <Color>[Colors.orange.shade200, Colors.pinkAccent],
          ),
        ),
        padding: const EdgeInsets.all(12.0),
        child: Row(
          children: [
            Icon((icon != null) ? icon : Icons.apple),
            SizedBox(
              width: 12,
            ),
            Text(
              title,
              style: TextStyle(fontSize: fontSize),
            ),
          ],
        ),
      ),
    );
  }
}

class CustomElevatedButtonJewTube extends StatelessWidget {
  final title;
  final onPressed;
  final double width;
  final double fontSize;
  final bool? isGradientactive;
  final Color? textColor;
  final Color? backgroundColor;

  const CustomElevatedButtonJewTube({
    @required this.title,
    @required this.onPressed,
    this.textColor,
    this.backgroundColor,
    this.width = 4.0,
    this.fontSize = 17.0,
    this.isGradientactive = true,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return ElevatedButton(
      onPressed: onPressed,
      style: ElevatedButton.styleFrom(
        padding: EdgeInsets.all(0.0),
        elevation: 0,
        backgroundColor: backgroundColor,
        shape: new RoundedRectangleBorder(
          borderRadius: new BorderRadius.circular(10.0),
        ),
      ),
      child: Container(
        alignment: Alignment.center,
        width: width,
        decoration: BoxDecoration(
          color: backgroundColor,
          borderRadius: BorderRadius.all(Radius.circular(10.0)),
        ),
        padding: const EdgeInsets.all(12.0),
        child: Text(
          title,
          style: TextStyle(fontSize: fontSize, color: textColor),
        ),
      ),
    );
  }
}
