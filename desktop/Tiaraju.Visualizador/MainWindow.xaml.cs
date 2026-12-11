using System.Printing;
using System.Windows;
using System.Windows.Controls;
using System.Windows.Input;
using System.Windows.Interop;
using System.Windows.Media;

namespace Tiaraju.Visualizador;

public partial class MainWindow : Window
{
    private readonly ClienteTiaraju _cliente = new();
    private readonly string? _codigo;
    private readonly bool _demonstracao;
    private SessaoDocumento? _sessao;
    private int _numero = 1;

    public MainWindow(string? codigo, bool demonstracao)
    {
        _codigo = codigo;
        _demonstracao = demonstracao;
        InitializeComponent();
        SourceInitialized += (_, _) => ProtecaoCaptura.Aplicar(new WindowInteropHelper(this).Handle);
        Loaded += async (_, _) => await CarregarAsync();
    }

    private async Task CarregarAsync()
    {
        try
        {
            _sessao = await _cliente.AbrirAsync(_codigo, _demonstracao);
            Titulo.Text = _sessao.Titulo;
            Usuario.Text = _sessao.Usuario;
            BotaoImprimir.IsEnabled = _sessao.PodeImprimir;
            BotaoControlada.IsEnabled = _sessao.PodeCopiaControlada;
            await MostrarPaginaAsync();
        }
        catch (Exception ex)
        {
            Status.Text = ex.Message;
            BotaoAnterior.IsEnabled = false;
            BotaoProxima.IsEnabled = false;
            BotaoImprimir.IsEnabled = false;
            BotaoControlada.IsEnabled = false;
        }
    }

    private async Task MostrarPaginaAsync()
    {
        if (_sessao == null)
        {
            return;
        }

        Pagina.Source = await _cliente.PaginaAsync(_numero);
        Status.Text = $"Página {_numero} de {_sessao.Paginas}";
        BotaoAnterior.IsEnabled = _numero > 1;
        BotaoProxima.IsEnabled = _numero < _sessao.Paginas;
    }

    private async void PaginaAnterior(object sender, RoutedEventArgs e)
    {
        if (_numero <= 1)
        {
            return;
        }

        _numero--;
        await MostrarPaginaAsync();
    }

    private async void PaginaProxima(object sender, RoutedEventArgs e)
    {
        if (_sessao == null || _numero >= _sessao.Paginas)
        {
            return;
        }

        _numero++;
        await MostrarPaginaAsync();
    }

    private async void Imprimir(object sender, RoutedEventArgs e)
    {
        await ImprimirAsync("nao_controlada");
    }

    private async void ImprimirControlada(object sender, RoutedEventArgs e)
    {
        await ImprimirAsync("controlada");
    }

    private async Task ImprimirAsync(string tipo)
    {
        try
        {
            var resposta = await _cliente.PedirImpressaoAsync(tipo);
            if (!resposta.Permitido)
            {
                Status.Text = resposta.Mensagem == "" ? "Impressão não permitida." : resposta.Mensagem;
                return;
            }

            var fila = LocalPrintServer.GetDefaultPrintQueue();
            var dialogo = new PrintDialog
            {
                PrintQueue = fila,
            };
            if (dialogo.PrintTicket != null)
            {
                dialogo.PrintTicket.CopyCount = 1;
            }
            dialogo.PrintVisual(Pagina, resposta.Marca == "" ? "Tiaraju" : resposta.Marca);
            Status.Text = resposta.NumeroCopia == null
                ? resposta.Marca
                : $"{resposta.Marca} · via {resposta.NumeroCopia}";
        }
        catch (Exception ex)
        {
            Status.Text = ex.Message;
        }
    }

    private void AoTecla(object sender, KeyEventArgs e)
    {
        if (e.Key == Key.PrintScreen || (e.Key == Key.P && Keyboard.Modifiers == ModifierKeys.Control) || (e.Key == Key.S && Keyboard.Modifiers == ModifierKeys.Control))
        {
            e.Handled = true;
        }
    }
}
