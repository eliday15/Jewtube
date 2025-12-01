import 'package:cached_network_image/cached_network_image.dart';
import 'package:jewtubefirestore/widgets/course_image_widget.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/courses/category.dart';
import 'package:jewtubefirestore/core/services/courses/normal_user_service.dart';
import 'package:jewtubefirestore/core/services/courses/settings_service.dart';
import 'package:jewtubefirestore/screens/courses/course_details_screen.dart';
import 'package:jewtubefirestore/screens/courses/course_play_screen.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/widgets/modern_dialogs.dart';
import 'package:provider/provider.dart';

import '../../core/model/courses/course.dart';
import '../../core/services/courses/course_service.dart';
import '../../core/viewmodels/theme_provider_view_model.dart';

class CoursesScreen extends StatefulWidget {
  @override
  _CoursesScreenState createState() => _CoursesScreenState();
}

class _CoursesScreenState extends State<CoursesScreen> {
  late Future<double> _coinsFuture;
  late Future<String> _bannerFuture;
  late Future<Map<String, dynamic>> _categoriesAndCoursesFuture;

  @override
  void initState() {
    super.initState();

    _coinsFuture = NormalUserService().getCoins();
    _bannerFuture = SettingsService().fetchMainBanner();
    _categoriesAndCoursesFuture = CourseService().fetchCategoriesAndCourses();
  }

  @override
  Widget build(BuildContext context) {
    final themeProvider = Provider.of<ThemeProviderViewModel>(context, listen: false);

    final screenWidth = MediaQuery.of(context).size.width;
    final isTablet = screenWidth >= 600; // Umbral típico para tablets como iPad

    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        //title: Text('JewTube Courses', style: TextStyle(color: themeProvider.isDarkMode ? Colors.white : Colors.black)),
        centerTitle: true,
        actions: [
          /*GestureDetector(
            onTap: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => JewTubeCoinsScreen()),
              );
            },
            child: Row(
              children: [
                FutureBuilder(
                  future: _coinsFuture,
                  builder: (context, snapshot) {
                    if (snapshot.connectionState == ConnectionState.waiting) {
                      return Container(
                        width: 40,
                        height: 40,
                        child: Center(
                          child: spinkitcircle,
                        ),
                      );
                    }
                    else if (snapshot.hasError) {
                      print('snapshot.error: ${snapshot.error}');
                      return Text('Error load coins');
                    }
                    else if (!snapshot.hasData || snapshot.data == null) {
                      return Text('0');
                    }

                    return Text(
                      '${snapshot.data?.toInt()}',
                      style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                    );
                  },
                ),
                SizedBox(width: 5), // Espacio entre el texto y el ícono
                Icon(Icons.monetization_on, size: 24), // Ícono de monedas
                SizedBox(width: 10), // Espacio a la derecha del ícono
              ],
            ),
          ),*/
        ],
      ),
      body: FutureBuilder<Map<String, dynamic>>(
    future: _categoriesAndCoursesFuture,
    builder: (context, snapshot) {
      if (snapshot.connectionState == ConnectionState.waiting) {
        return Center(child: spinkitcircle);
      } else if (snapshot.hasError) {
        return Center(child: Text('Error: ${snapshot.error}'));
      } else if (!snapshot.hasData || snapshot.data!.isEmpty) {
        return const Center(child: Text('No hay categorías/cursos disponibles'));
      }

      final data = snapshot.data!;
      final categories = data['categories'] as List<CourseCategory>;
      if (categories.where((category) => category.id == -1).isEmpty) {
        categories.insert(0, CourseCategory(id: -1, name: "My Purchases", enabled: true));
      }

      final courses = data['courses'] as List<Course>;

      return ListView(
        physics: const BouncingScrollPhysics(), // Hace el scroll más fluido
        children: [
          // FutureBuilder para el Banner
          FutureBuilder<String>(
            future: _bannerFuture, // Carga el banner
            builder: (context, snapshot) {
              if (snapshot.connectionState == ConnectionState.waiting) {
                return SizedBox(
                  height: 150,
                  child: Container(),
                );
              } else if (snapshot.hasError) {
                return const SizedBox(
                  height: 150,
                  child: Center(child: Text('Error al cargar el banner')),
                );
              } else if (!snapshot.hasData || snapshot.data!.isEmpty) {
                return const SizedBox(
                  height: 150,
                  child: Center(child: Text('No hay banner disponible')),
                );
              }

              final bannerUrl = snapshot.data!; // URL del banner
              return Padding(
                padding: const EdgeInsets.symmetric(vertical: 8.0),
                child: CourseImageWidget(
                  imageUrl: bannerUrl,
                  width: double.infinity, // Ocupar todo el ancho
                  height: !isTablet ? 200 : 400,
                  fit: BoxFit.cover, // Ajustar imagen sin distorsión
                ),
              );
            },
          ),

          // Lista de categorías y cursos
          ...categories.map((category) {
            List<Course> fixedCourses =
            courses.where((course) => course.categoryId == category.id).toList();

            if (category.id == -1) {
              fixedCourses = courses.where((course) => course.purchased).toList();
            }

            if (fixedCourses.isEmpty) return const SizedBox.shrink(); // Evitar espacio vacío

            return Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Encabezado de categoría
                Padding(
                  padding: const EdgeInsets.all(8.0),
                  child: Text(
                    category.name,
                    style: const TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),

                // Slider horizontal para los cursos
                SizedBox(
                  height: 200,
                  child: ListView.builder(
                    scrollDirection: Axis.horizontal,
                    itemCount: fixedCourses.length,
                    itemBuilder: (context, courseIndex) {
                      final course = fixedCourses[courseIndex];
                      return Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 8.0),
                        child: CourseCard(course: course),
                      );
                    },
                  ),
                ),

                const SizedBox(height: 5),
              ],
            );
          }).toList(),
        ],
      );
    },
    )
    );
  }
}

class CourseCard extends StatelessWidget {
  final Course course;

  CourseCard({
    Key? key,
    required this.course,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: () {
        Navigator.push(
          context,
          MaterialPageRoute(
            builder: (context) => CourseDetailsScreen(course: course),
          ),
        );
      },
      child: Container(
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(12),
          color: Colors.white,
          boxShadow: [
            BoxShadow(
              color: Colors.black.withOpacity(0.1),
              blurRadius: 4,
              offset: Offset(0, 2),
            ),
          ],
        ),
        child: ClipRRect(
          borderRadius: BorderRadius.circular(12),
          child: Stack(
            children: [
              // Imagen de fondo
              CourseImageWidget(
                imageUrl: course.thumbnailUrl,
                height: 220,
                width: 135,
                fit: BoxFit.cover,
                borderRadius: BorderRadius.circular(8),
              ),

              // Contenido superpuesto
              /*Positioned.fill(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.end,
                  children: [
                    // Título del curso
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 8.0),
                      child: Text(
                        course.title,
                        style: const TextStyle(
                          fontWeight: FontWeight.bold,
                          fontSize: 16,
                          color: Colors.white,
                          shadows: [
                            Shadow(
                              blurRadius: 4.0,
                              color: Colors.black,
                              offset: Offset(0, 2),
                            ),
                          ],
                        ),
                        textAlign: TextAlign.center,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    const SizedBox(height: 8),

                    // Precio del curso
                    Text(
                      '\$${course.price.toString()}',
                      style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 14,
                        color: Colors.green,
                        shadows: [
                          Shadow(
                            blurRadius: 4.0,
                            color: Colors.black,
                            offset: Offset(0, 2),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 8),

                    // Botones
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                      children: [
                        // Botón de abrir
                        ElevatedButton(
                          onPressed: () {
                            // Acción para descargar o abrir
                          },
                          child: const Icon(Icons.open_in_new, color: Colors.white),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.indigo,
                            shape: const CircleBorder(),
                            padding: const EdgeInsets.all(16),
                          ),
                        ),

                        // Botón de reproducir
                        ElevatedButton(
                          onPressed: () async {
                            await ModernDialogs.showLoadingDialog(context, message: "Loading trailer...");
                            try {
                              final url = await CourseService().generateTrailerUrl(course.id!);
                              Navigator.of(context).pop();
                              Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder: (context) =>
                                      CoursePlayScreen(videoUrl: url),
                                ),
                              );
                            } catch (e) {
                              Navigator.of(context).pop();
                              await ModernDialogs.showErrorDialog(
                                context,
                                title: "Error",
                                message: "Unable to load trailer. Please try again.",
                              );
                            }
                          },
                          child: const Icon(Icons.play_arrow, color: Colors.white),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.red,
                            shape: const CircleBorder(),
                            padding: const EdgeInsets.all(16),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                  ],
                ),
              ),*/
            ],
          ),
        ),
      ),
    );
  }

}
