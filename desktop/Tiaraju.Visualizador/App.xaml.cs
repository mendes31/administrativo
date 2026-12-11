using System.Windows;

namespace Tiaraju.Visualizador;

public partial class App : Application
{
    private void AoIniciar(object sender, StartupEventArgs e)
    {
        var codigo = ProtocoloAbertura.ExtrairCodigo(e.Args);
        var demonstracao = e.Args.Any(arg => arg.Equals("--demo", StringComparison.OrdinalIgnoreCase));
        var janela = new MainWindow(codigo, demonstracao);
        janela.Show();
    }
}
