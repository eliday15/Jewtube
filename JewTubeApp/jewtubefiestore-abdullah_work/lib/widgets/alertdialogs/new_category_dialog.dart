import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/category.dart';
import 'package:jewtubefirestore/core/viewmodels/categoryviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:provider/provider.dart';
import '../myavatar.dart';

class CreateNewCategoryDialogBox extends StatefulWidget {
  const CreateNewCategoryDialogBox({Key? key}) : super(key: key);

  @override
  _CreateNewCategoryDialogBoxState createState() =>
      _CreateNewCategoryDialogBoxState();
}

class _CreateNewCategoryDialogBoxState
    extends State<CreateNewCategoryDialogBox> {
  PlatformFile? profileImageFile;
  final categoryNameController = TextEditingController();
  bool isChannelCreationInPrgoress = false;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
        child: contentBox(context),
      ),
    );
  }

  contentBox(context) {
    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.all(10.0),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            SizedBox(height: 10.0),
            Text(
              'ADD A CATEGORY',
              style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
            ),
            SizedBox(height: 10.0),
            Consumer<FilePickerViewModel>(
              builder: (context, filepicker, child) {
                profileImageFile = filepicker.pickedFile.platformFile;
                // print('path:' + profileImageFile?.path);

                return MyAvatar(
                  pickedFile: filepicker.pickedFile.platformFile,
                  onTap: () => Methods.chooseFileFromGallery(context,
                      fileType: FileType.image),
                );
              },
            ),
            SizedBox(height: 10.0),
            Padding(
              padding: const EdgeInsets.only(left: 10.0, right: 10.0),
              child: TextFormField(
                controller: categoryNameController,
                decoration: InputDecoration(hintText: 'Category Name'),
              ),
            ),
            SizedBox(height: 10.0),
            Padding(
              padding: const EdgeInsets.only(left: 10.0, right: 10.0),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                mainAxisSize: MainAxisSize.min,
                children: [
                  //
                  Container(
                    width: 110.0,
                    child: TextButton(
                      onPressed: () async {
                        final categoryViewModel =
                            Provider.of<CategoryViewModel>(context,
                                listen: false);

                        setState(() {
                          isChannelCreationInPrgoress = true;
                        });
                        debugPrint('before uploding');

                        await categoryViewModel.createCategory(
                          context,
                          category: Category(
                              categoryName: categoryNameController.text.trim()),
                          // Channel(
                          //     categoryName: categoryNameController.text.trim()),
                          imagefile: profileImageFile,
                        );
                        debugPrint('after uploding');
                        Navigator.pop(context);
                      },
                      style:
                          TextButton.styleFrom(backgroundColor: Colors.green),
                      child: Text(
                        'ADD',
                        style: TextStyle(color: Colors.white, fontSize: 18.0),
                      ),
                    ),
                  ),
                  //
                  SizedBox(width: 15.0),

                  //
                  Container(
                    width: 110.0,
                    child: TextButton(
                      onPressed: () => Navigator.pop(context),
                      style: TextButton.styleFrom(
                        backgroundColor: Colors.green,
                      ),
                      child: Text(
                        'CANCEL',
                        style: TextStyle(color: Colors.white, fontSize: 18.0),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            Visibility(
              visible: isChannelCreationInPrgoress,
              child: Padding(
                padding: const EdgeInsets.all(15.0),
                child: spinkitcircle,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
