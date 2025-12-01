import 'package:flutter/material.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';

class CustomAlertDialog extends StatelessWidget {
  final String title;
  final String content;
  final VoidCallback onConfirmClick;
  const CustomAlertDialog({
    required this.onConfirmClick,
    this.title = 'Delete',
    this.content = 'Are you sure you want to delete this channel',
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Dialog(
      elevation: 1.0,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: SingleChildScrollView(
        child: Padding(
          padding: const EdgeInsets.all(10.0),
          child: Column(
            children: [
              SizedBox(height: 15.0),
              Text(
                title,
                style: TextStyle(fontWeight: FontWeight.bold, fontSize: 22.0),
              ),
              SizedBox(height: 25.0),
              Text(
                content,
                style: TextStyle(fontSize: 18.0, color: MyColors.greyColor),
                textAlign: TextAlign.center,
              ),
              SizedBox(height: 30.0),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                children: [
                  MyCustomButton(onTap: () => Navigator.pop(context)),
                  MyCustomButton(
                    text: 'DELETE',
                    textColor: Colors.white,
                    onTap: onConfirmClick,
                    backgroundColor: MyColors.primaryColor,
                  )
                ],
              ),
              SizedBox(height: 15.0),
            ],
          ),
        ),
      ),
    );
    // AlertDialog(
    //   title: Text(title),
    //   content: Text(content),
    //   actions: [
    //     TextButton(
    //       onPressed: onConfirmClick,
    //       style: TextButton.styleFrom(backgroundColor: Colors.green),
    //       child: Text(
    //         'Yes',
    //         style: TextStyle(color: Colors.white, fontSize: 18.0),
    //       ),
    //     ),
    //     TextButton(
    //       onPressed: () => Navigator.pop(context),
    //       style: TextButton.styleFrom(backgroundColor: Colors.red),
    //       child: Text(
    //         'No',
    //         style: TextStyle(color: Colors.white, fontSize: 18.0),
    //       ),
    //     ),
    //   ],
    // );
  }
}

class MyCustomButton extends StatelessWidget {
  final String text;
  final Color backgroundColor;
  final Color textColor;
  final bool enableShadow;
  final VoidCallback? onTap;
  const MyCustomButton({
    this.text = 'CANCEL',
    this.backgroundColor = Colors.transparent,
    this.textColor = const Color(0xff898989),
    this.enableShadow = false,
    this.onTap,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12.0, horizontal: 20.0),
        decoration: BoxDecoration(
          color: backgroundColor,
          border: Border.all(color: textColor),
          borderRadius: BorderRadius.circular(8.0),
          boxShadow: enableShadow
              ? [
                  BoxShadow(
                    color: Colors.grey.withOpacity(0.3),
                    spreadRadius: 2,
                    blurRadius: 2,
                    offset: Offset(0, 0),
                  ),
                ]
              : [],
        ),
        child: Text(text, style: TextStyle(color: textColor)),
      ),
    );
  }
}

class CustomAlertDialog2 extends StatelessWidget {
  final String title;
  final String content;
  final VoidCallback onConfirmClick;
  const CustomAlertDialog2({
    required this.onConfirmClick,
    this.title = 'Delete',
    this.content = 'Are you sure you want to delete this channel',
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Dialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: SingleChildScrollView(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 10),
          child: Column(
            children: [
              SizedBox(height: 15.0),
              Text(
                title,
                textAlign: TextAlign.center,
                style: TextStyle(fontWeight: FontWeight.bold, fontSize: 22.0),
              ),
              SizedBox(height: 25.0),
              Text(
                content,
                style: TextStyle(fontSize: 18.0, color: MyColors.greyColor),
                textAlign: TextAlign.start,
              ),
              SizedBox(height: 30.0),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                children: [
                  MyCustomButton(onTap: () => Navigator.pop(context)),
                  MyCustomButton(
                    text: 'SEND',
                    textColor: Colors.white,
                    onTap: onConfirmClick,
                    backgroundColor: MyColors.primaryColor,
                  )
                ],
              ),
              SizedBox(height: 15.0),
            ],
          ),
        ),
      ),
    );
  }
}
