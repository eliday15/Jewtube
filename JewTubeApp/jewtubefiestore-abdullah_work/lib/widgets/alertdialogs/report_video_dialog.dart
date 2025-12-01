// ignore_for_file: public_member_api_docs, sort_constructors_first
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/repositories/api_report_repository.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/widgets/custom_text_field_2.dart';
import 'package:jewtubefirestore/utils/locator.dart';

import '../../generated/l10n.dart';

class ReportVideoDialogBox extends StatefulWidget {
  final Video video;
  const ReportVideoDialogBox(this.video, {Key? key}) : super(key: key);

  @override
  _ReportVideoDialogBoxState createState() => _ReportVideoDialogBoxState();
}

class _ReportVideoDialogBoxState extends State<ReportVideoDialogBox> {
  final formKey = GlobalKey<FormState>();
  final textEditingController = TextEditingController();

  final reportOptionList = [
    'Sexual Content',
    'Violent or repulsive content',
    'Misinformation',
    'Promotes terrorism',
    'Infringes my rights',
    'Spam or misleading',
    'Harmful or dangerous acts',
    'Harassment or bullying',
    'Hateful or abusive content',
    'Other'
  ];

  var selectedItem = '';

  List<String> rejectionReasonList = [];

  // if other selected then show sent button
  bool isOtherOptionSelected = false;

  // Loading and error states
  bool _isSubmitting = false;
  String? _errorMessage;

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
        child: contentBox(),
      ),
    );
  }

  contentBox() {
    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.only(left: 10, top: 8, bottom: 20),
        child: Form(
          key: formKey,
          child: Column(
            children: [
              Column(
                children: reportOptionList
                    .map(
                      (r) => CheckboxListTile(
                        title: Text(r),
                        value: selectedItem == r,
                        activeColor: MyColors.primaryColor,
                        onChanged: (value) {
                          if (value != null) {
                            selectedItem = r;
                            setState(() {});
                          }
                        },
                      ),
                    )
                    .toList(),
              ),

              //
              Visibility(
                visible: selectedItem == 'Other',
                child: CustomTextField2(
                  textEditingController: textEditingController,
                  keyboardType: TextInputType.name,
                  hint: "Write reason of report",
                  validator: (value) {
                    if (selectedItem != 'Other' &&
                        (value == null || value.isEmpty)) {
                      return "This field can't be empty";
                    }
                    return null;
                  },
                ),
              ),

              SizedBox(height: 16.0),

              // Error message display
              if (_errorMessage != null)
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 20.0, vertical: 8.0),
                  child: Text(
                    _errorMessage!,
                    style: TextStyle(color: Colors.red, fontSize: 13),
                    textAlign: TextAlign.center,
                  ),
                ),

              Padding(
                padding: const EdgeInsets.only(right: 20.0),
                child: Align(
                  alignment: Alignment.centerRight,
                  child: ElevatedButton(
                    onPressed: _isSubmitting ? null : () async {
                      if (formKey.currentState!.validate()) {
                        setState(() {
                          _isSubmitting = true;
                          _errorMessage = null;
                        });

                        late String reportReason;
                        String? description;

                        if (selectedItem == 'Other') {
                          reportReason = 'Other';
                          description = textEditingController.text.trim();
                        } else {
                          reportReason = selectedItem;
                        }

                        try {
                          final reportRepository = locator<ApiReportRepository>();
                          final result = await reportRepository.submitReport(
                            reportableType: 'video',
                            reportableId: widget.video.id!,
                            reason: reportReason,
                            description: description,
                          );

                          if (result['success'] == true) {
                            // Show success message
                            if (mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(result['message'] ?? 'Report submitted successfully'),
                                  backgroundColor: Colors.green,
                                ),
                              );
                              Navigator.pop(context);
                            }
                          } else {
                            // Show error message
                            setState(() {
                              _errorMessage = result['error'] ?? 'Failed to submit report';
                              _isSubmitting = false;
                            });
                          }
                        } catch (e) {
                          setState(() {
                            _errorMessage = 'An unexpected error occurred. Please try again.';
                            _isSubmitting = false;
                          });
                        }
                      }
                    },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: MyColors.primaryColor,
                      elevation: 0.0,
                      disabledBackgroundColor: MyColors.primaryColor.withValues(alpha: 0.5),
                    ),
                    child: _isSubmitting
                        ? SizedBox(
                            width: 20,
                            height: 20,
                            child: CircularProgressIndicator(
                              color: Colors.white,
                              strokeWidth: 2,
                            ),
                          )
                        : Text(
                            S.of(context).sent,
                            style: TextStyle(color: Colors.white),
                          ),
                  ),
                ),
              )
            ],
          ),
        ),
      ),
    );
  }
}
