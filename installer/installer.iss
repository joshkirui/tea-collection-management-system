; =====================================================================
;  Tea Collection Management System - Windows installer
;  Build with:  installer\build_installer.ps1
; =====================================================================

#define MyAppName "Tea Collection Management System"
#ifndef MyAppVersion
  #define MyAppVersion "1.0.0"
#endif
#define MyAppPublisher "Joshua Kipkoech"
#define MyAppURL "https://github.com/joshkirui/tea-collection-management-system"
#define MyAppExeName "TeaCollectionSystem.exe"

[Setup]
AppId={{7C4F5B62-3D2A-4E5B-9D1B-2F6A8C0E4D71}
AppName={#MyAppName}
AppVersion={#MyAppVersion}
AppVerName={#MyAppName} {#MyAppVersion}
AppPublisher={#MyAppPublisher}
AppPublisherURL={#MyAppURL}
AppSupportURL={#MyAppURL}
AppUpdatesURL={#MyAppURL}
VersionInfoVersion=1.0.0.0
VersionInfoCompany={#MyAppPublisher}
VersionInfoDescription={#MyAppName} Setup
VersionInfoCopyright=Copyright (c) 2026 {#MyAppPublisher}
DefaultDirName={autopf}\{#MyAppName}
DefaultGroupName={#MyAppName}
DisableProgramGroupPage=yes
DisableWelcomePage=no
AllowNoIcons=yes
PrivilegesRequired=lowest
PrivilegesRequiredOverridesAllowed=commandline
OutputDir=..\dist
OutputBaseFilename=TeaCollectionSystem-Setup-{#MyAppVersion}
SetupIconFile=launcher\app.ico
UninstallDisplayIcon={app}\{#MyAppExeName}
UninstallDisplayName={#MyAppName}
Compression=lzma2/max
SolidCompression=yes
WizardStyle=modern
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible
MinVersion=10.0
CloseApplications=no
RestartApplications=no
SetupLogging=yes
UsePreviousAppDir=yes

[Tasks]
Name: "desktopicon"; Description: "Create a desktop shortcut"; GroupDescription: "Additional shortcuts:"; Flags: checkedonce

[Files]
Source: "build\payload\*"; DestDir: "{app}"; Flags: recursesubdirs createallsubdirs ignoreversion

[Icons]
Name: "{group}\{#MyAppName}"; Filename: "{app}\{#MyAppExeName}"; IconFilename: "{app}\{#MyAppExeName}"
Name: "{group}\Stop Tea Collection System"; Filename: "{app}\StopTeaCollectionSystem.exe"; IconFilename: "{app}\StopTeaCollectionSystem.exe"
Name: "{group}\User Manual"; Filename: "{app}\docs\User_Manual.pdf"
Name: "{group}\Project Documentation"; Filename: "{app}\docs\Project_Documentation.pdf"
Name: "{group}\Uninstall {#MyAppName}"; Filename: "{uninstallexe}"
Name: "{autodesktop}\{#MyAppName}"; Filename: "{app}\{#MyAppExeName}"; IconFilename: "{app}\{#MyAppExeName}"; Tasks: desktopicon

[Run]
Filename: "{app}\{#MyAppExeName}"; Description: "Launch {#MyAppName}"; Flags: nowait postinstall skipifsilent

[UninstallRun]
Filename: "{app}\StopTeaCollectionSystem.exe"; Parameters: "--stop --quiet"; Flags: runhidden; RunOnceId: "StopTeaServers"

[UninstallDelete]
Type: filesandordirs; Name: "{app}\data"
Type: filesandordirs; Name: "{app}\storage"
Type: filesandordirs; Name: "{app}\app\storage\logs"
Type: filesandordirs; Name: "{app}\app\storage\sessions"
Type: filesandordirs; Name: "{app}\app\assets\uploads"

[Code]
function PrepareToInstall(var NeedsRestart: Boolean): String;
var
  ResultCode: Integer;
begin
  Result := '';
  { Stop a previous installation before replacing its files. }
  if FileExists(ExpandConstant('{app}\StopTeaCollectionSystem.exe')) then
    Exec(ExpandConstant('{app}\StopTeaCollectionSystem.exe'), '--stop --quiet', '',
      SW_HIDE, ewWaitUntilTerminated, ResultCode);
end;

function InitializeUninstall(): Boolean;
begin
  Result := True;
  if not UninstallSilent then
  begin
    if MsgBox('Uninstalling will permanently delete all farmers, collections, ' +
      'deductions and payments stored on this computer.' + #13#10#13#10 +
      'Copy the "data" folder first if you need a backup.' + #13#10#13#10 +
      'Do you want to continue?', mbConfirmation, MB_YESNO) = IDNO then
      Result := False;
  end;
end;
