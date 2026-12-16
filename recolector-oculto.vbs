' Lanza recolector.cmd sin abrir ninguna ventana de consola.
' La tarea programada «NEOESTADO recolector» ejecuta: wscript.exe "<carpeta>\recolector-oculto.vbs"
' Espera a que termine (True) para que la tarea quede "en ejecucion" mientras descarga.
Dim fso, carpeta
Set fso = CreateObject("Scripting.FileSystemObject")
carpeta = fso.GetParentFolderName(WScript.ScriptFullName)
CreateObject("WScript.Shell").Run """" & carpeta & "\recolector.cmd""", 0, True
