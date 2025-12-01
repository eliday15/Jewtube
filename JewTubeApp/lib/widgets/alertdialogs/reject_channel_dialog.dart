// ignore_for_file: public_member_api_docs, sort_constructors_first
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/screens/auth/local_widgets/customelevatedbtn.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/widgets/custom_text_field_2.dart';

import '../../generated/l10n.dart';

class RejectionModel {
  String title;
  bool isSelected;
  RejectionModel({
    required this.title,
    required this.isSelected,
  });
}

class RejectChannelDialogBox extends StatefulWidget {
  final Function(List<String>) onRejectSend;
  const RejectChannelDialogBox({required this.onRejectSend, Key? key})
      : super(key: key);

  @override
  _RejectChannelDialogBoxState createState() => _RejectChannelDialogBoxState();
}

class _RejectChannelDialogBoxState extends State<RejectChannelDialogBox> {
  final formKey = GlobalKey<FormState>();
  final textEditingController = TextEditingController();

  final rejectionList = [
    RejectionModel(title: 'Inappropriate Cover', isSelected: false),
    RejectionModel(title: 'Inappropriate Name', isSelected: false),
    RejectionModel(title: 'Other', isSelected: false),
  ];

  List<String> rejectionReasonList = [];

  // if other selected then show sent button
  bool isOtherOptionSelected = false;

  @override
  void dispose() {
    textEditingController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Dialog(
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(10),
        ),
        child: contentBox(context),
      ),
    );
  }

  contentBox(context) {
    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.only(left: 10, top: 8, bottom: 20),
        child: Form(
          key: formKey,
          child: Column(
            children: [
              Column(
                children: rejectionList
                    .map(
                      (r) => CheckboxListTile(
                        title: Text(r.title),
                        value: r.isSelected,
                        // checkColor: MyColors.primaryColor,
                        activeColor: MyColors.primaryColor,
                        onChanged: (value) {
                          if (value != null) {
                            int index = rejectionList.indexOf(r);
                            rejectionList[index].isSelected = value;
                            String title = rejectionList[index].title;

                            if (value && title != 'Other') {
                              rejectionReasonList.add(title);
                            } else {
                              rejectionReasonList
                                  .remove(rejectionList[index].title);
                            }

                            if (title == 'Other') {
                              isOtherOptionSelected = value;
                            }

                            setState(() {});
                          }
                        },
                      ),
                    )
                    .toList(),
              ),

              //
              Visibility(
                visible: isOtherOptionSelected,
                child: CustomTextField2(
                  textEditingController: textEditingController,
                  keyboardType: TextInputType.name,
                  hint: "Write comment here...",
                  validator: (value) {
                    if (isOtherOptionSelected &&
                        (value == null || value.isEmpty)) {
                      return "This field can't be empty";
                    }
                    return null;
                  },
                ),
              ),

              SizedBox(height: 16.0),

              Padding(
                padding: const EdgeInsets.only(right: 20.0),
                child: Align(
                  alignment: Alignment.centerRight,
                  child: ElevatedButton(
                    onPressed: () => widget.onRejectSend(rejectionReasonList),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: MyColors.primaryColor,
                      elevation: 0.0,
                    ),
                    child: Text(S.of(context).sent),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
