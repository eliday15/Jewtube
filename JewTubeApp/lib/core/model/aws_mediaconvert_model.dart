// To parse this JSON data, do
//
//     final mediaConvert = mediaConvertFromJson(jsonString);

import 'dart:convert';

MediaConvert mediaConvertFromJson(String str) =>
    MediaConvert.fromJson(json.decode(str));

String mediaConvertToJson(MediaConvert data) => json.encode(data.toJson());

class MediaConvert {
  MediaConvert({
    required this.queue,
    required this.userMetadata,
    required this.role,
    required this.settings,
    required this.accelerationSettings,
    required this.statusUpdateInterval,
    required this.priority,
  });

  String queue;
  UserMetadata userMetadata;
  String role;
  Settings settings;
  AccelerationSettings accelerationSettings;
  String statusUpdateInterval;
  int priority;

  factory MediaConvert.fromJson(Map<String, dynamic> json) => MediaConvert(
        queue: json["Queue"],
        userMetadata: UserMetadata.fromJson(json["UserMetadata"]),
        role: json["Role"],
        settings: Settings.fromJson(json["Settings"]),
        accelerationSettings:
            AccelerationSettings.fromJson(json["AccelerationSettings"]),
        statusUpdateInterval: json["StatusUpdateInterval"],
        priority: json["Priority"],
      );

  Map<String, dynamic> toJson() => {
        "Queue": queue,
        "UserMetadata": userMetadata.toJson(),
        "Role": role,
        "Settings": settings.toJson(),
        "AccelerationSettings": accelerationSettings.toJson(),
        "StatusUpdateInterval": statusUpdateInterval,
        "Priority": priority,
      };
}

class AccelerationSettings {
  AccelerationSettings({
    required this.mode,
  });

  String mode;

  factory AccelerationSettings.fromJson(Map<String, dynamic> json) =>
      AccelerationSettings(
        mode: json["Mode"],
      );

  Map<String, dynamic> toJson() => {
        "Mode": mode,
      };
}

class Settings {
  Settings({
    required this.timecodeConfig,
    required this.outputGroups,
    required this.inputs,
  });

  TimecodeConfig timecodeConfig;
  List<OutputGroup> outputGroups;
  List<Input> inputs;

  factory Settings.fromJson(Map<String, dynamic> json) => Settings(
        timecodeConfig: TimecodeConfig.fromJson(json["TimecodeConfig"]),
        outputGroups: List<OutputGroup>.from(
            json["OutputGroups"].map((x) => OutputGroup.fromJson(x))),
        inputs: List<Input>.from(json["Inputs"].map((x) => Input.fromJson(x))),
      );

  Map<String, dynamic> toJson() => {
        "TimecodeConfig": timecodeConfig.toJson(),
        "OutputGroups": List<dynamic>.from(outputGroups.map((x) => x.toJson())),
        "Inputs": List<dynamic>.from(inputs.map((x) => x.toJson())),
      };
}

class Input {
  Input({
    required this.audioSelectors,
    required this.videoSelector,
    required this.timecodeSource,
    required this.fileInput,
  });

  AudioSelectors audioSelectors;
  UserMetadata videoSelector;
  String timecodeSource;
  String fileInput;

  factory Input.fromJson(Map<String, dynamic> json) => Input(
        audioSelectors: AudioSelectors.fromJson(json["AudioSelectors"]),
        videoSelector: UserMetadata.fromJson(json["VideoSelector"]),
        timecodeSource: json["TimecodeSource"],
        fileInput: json["FileInput"],
      );

  Map<String, dynamic> toJson() => {
        "AudioSelectors": audioSelectors.toJson(),
        "VideoSelector": videoSelector.toJson(),
        "TimecodeSource": timecodeSource,
        "FileInput": fileInput,
      };
}

class AudioSelectors {
  AudioSelectors({
    required this.audioSelector1,
  });

  AudioSelector1 audioSelector1;

  factory AudioSelectors.fromJson(Map<String, dynamic> json) => AudioSelectors(
        audioSelector1: AudioSelector1.fromJson(json["Audio Selector 1"]),
      );

  Map<String, dynamic> toJson() => {
        "Audio Selector 1": audioSelector1.toJson(),
      };
}

class AudioSelector1 {
  AudioSelector1({
    required this.defaultSelection,
  });

  String defaultSelection;

  factory AudioSelector1.fromJson(Map<String, dynamic> json) => AudioSelector1(
        defaultSelection: json["DefaultSelection"],
      );

  Map<String, dynamic> toJson() => {
        "DefaultSelection": defaultSelection,
      };
}

class UserMetadata {
  UserMetadata();

  factory UserMetadata.fromJson(Map<String, dynamic> json) => UserMetadata();

  Map<String, dynamic> toJson() => {};
}

class OutputGroup {
  OutputGroup({
    required this.name,
    required this.outputs,
    required this.outputGroupSettings,
  });

  String name;
  List<Output> outputs;
  OutputGroupSettings outputGroupSettings;

  factory OutputGroup.fromJson(Map<String, dynamic> json) => OutputGroup(
        name: json["Name"],
        outputs:
            List<Output>.from(json["Outputs"].map((x) => Output.fromJson(x))),
        outputGroupSettings:
            OutputGroupSettings.fromJson(json["OutputGroupSettings"]),
      );

  Map<String, dynamic> toJson() => {
        "Name": name,
        "Outputs": List<dynamic>.from(outputs.map((x) => x.toJson())),
        "OutputGroupSettings": outputGroupSettings.toJson(),
      };
}

class OutputGroupSettings {
  OutputGroupSettings({
    required this.type,
    required this.hlsGroupSettings,
  });

  String type;
  HlsGroupSettings hlsGroupSettings;

  factory OutputGroupSettings.fromJson(Map<String, dynamic> json) =>
      OutputGroupSettings(
        type: json["Type"],
        hlsGroupSettings: HlsGroupSettings.fromJson(json["HlsGroupSettings"]),
      );

  Map<String, dynamic> toJson() => {
        "Type": type,
        "HlsGroupSettings": hlsGroupSettings.toJson(),
      };
}

class HlsGroupSettings {
  HlsGroupSettings({
    required this.segmentLength,
    required this.destination,
    required this.minSegmentLength,
  });

  int segmentLength;
  String destination;
  int minSegmentLength;

  factory HlsGroupSettings.fromJson(Map<String, dynamic> json) =>
      HlsGroupSettings(
        segmentLength: json["SegmentLength"],
        destination: json["Destination"],
        minSegmentLength: json["MinSegmentLength"],
      );

  Map<String, dynamic> toJson() => {
        "SegmentLength": segmentLength,
        "Destination": destination,
        "MinSegmentLength": minSegmentLength,
      };
}

class Output {
  Output({
    required this.preset,
    required this.outputSettings,
    required this.nameModifier,
  });

  String preset;
  OutputSettings outputSettings;
  String nameModifier;

  factory Output.fromJson(Map<String, dynamic> json) => Output(
        preset: json["Preset"],
        outputSettings: OutputSettings.fromJson(json["OutputSettings"]),
        nameModifier: json["NameModifier"],
      );

  Map<String, dynamic> toJson() => {
        "Preset": preset,
        "OutputSettings": outputSettings.toJson(),
        "NameModifier": nameModifier,
      };
}

class OutputSettings {
  OutputSettings({
    required this.hlsSettings,
  });

  HlsSettings hlsSettings;

  factory OutputSettings.fromJson(Map<String, dynamic> json) => OutputSettings(
        hlsSettings: HlsSettings.fromJson(json["HlsSettings"]),
      );

  Map<String, dynamic> toJson() => {
        "HlsSettings": hlsSettings.toJson(),
      };
}

class HlsSettings {
  HlsSettings({
    required this.segmentModifier,
  });

  String segmentModifier;

  factory HlsSettings.fromJson(Map<String, dynamic> json) => HlsSettings(
        segmentModifier: json["SegmentModifier"],
      );

  Map<String, dynamic> toJson() => {
        "SegmentModifier": segmentModifier,
      };
}

class TimecodeConfig {
  TimecodeConfig({
    required this.source,
  });

  String source;

  factory TimecodeConfig.fromJson(Map<String, dynamic> json) => TimecodeConfig(
        source: json["Source"],
      );

  Map<String, dynamic> toJson() => {
        "Source": source,
      };
}
