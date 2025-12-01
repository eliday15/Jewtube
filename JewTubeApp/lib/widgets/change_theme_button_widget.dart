import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
import 'package:provider/provider.dart';

class ChangeThemeButtonWidget extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    final themeProvider = Provider.of<ThemeProviderViewModel>(context);

    return Switch.adaptive(
      // activeColor: Theme.of(context).buttonColor,
      activeColor: Theme.of(context).colorScheme.secondary,
      value: themeProvider.isDarkMode,
      onChanged: (value) {
        final provider =
            Provider.of<ThemeProviderViewModel>(context, listen: false);
        provider.toggleTheme(value);
        provider.setThemeModeToLocalStorage();
      },
    );
  }
}
