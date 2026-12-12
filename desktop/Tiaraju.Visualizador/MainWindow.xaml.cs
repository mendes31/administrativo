using System.Printing;
using System.Windows;
using System.Windows.Controls;
using System.Windows.Documents;
using System.Windows.Input;
using System.Windows.Interop;
using System.Windows.Markup;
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
            var paginas = Math.Max(1, _sessao?.Paginas ?? 1);
            Status.Text = $"Preparando página 1 de {paginas}";
            var primeira = resposta.Registro > 0
                ? await _cliente.PaginaImpressaoAsync(1, resposta.Registro)
                : await _cliente.PaginaAsync(1);
            var paisagem = primeira.Width > primeira.Height && primeira.Height > 0;
            OrientarImpressao(dialogo, paisagem);
            var (largura, altura) = AreaDaFolha(dialogo, paisagem);
            var documento = new FixedDocument();
            for (var i = 1; i <= paginas; i++)
            {
                Status.Text = $"Preparando página {i} de {paginas}";
                var origem = i == 1
                    ? primeira
                    : resposta.Registro > 0
                        ? await _cliente.PaginaImpressaoAsync(i, resposta.Registro)
                        : await _cliente.PaginaAsync(i);
                if (i == _numero)
                {
                    Pagina.Source = origem;
                }
                var folha = new FixedPage
                {
                    Width = largura,
                    Height = altura,
                    Background = Brushes.White,
                };
                folha.Children.Add(new Image
                {
                    Source = origem,
                    Width = largura,
                    Height = altura,
                    Stretch = Stretch.Uniform,
                });
                var conteudo = new PageContent();
                ((IAddChild)conteudo).AddChild(folha);
                documento.Pages.Add(conteudo);
            }
            dialogo.PrintDocument(documento.DocumentPaginator, resposta.Marca == "" ? "Tiaraju" : resposta.Marca);
            Status.Text = resposta.NumeroCopia == null
                ? resposta.Marca
                : $"{resposta.Marca} · via {resposta.NumeroCopia}";
        }
        catch (Exception ex)
        {
            Status.Text = ex.Message;
        }
    }

    private static void OrientarImpressao(PrintDialog dialogo, bool paisagem)
    {
        var fila = dialogo.PrintQueue;
        var ticket = (dialogo.PrintTicket ?? fila.DefaultPrintTicket)?.Clone();
        if (ticket == null)
        {
            return;
        }

        ticket.PageOrientation = paisagem ? PageOrientation.Landscape : PageOrientation.Portrait;
        ticket.CopyCount = 1;
        var capacidades = fila.GetPrintCapabilities(fila.DefaultPrintTicket);
        var temA4 = capacidades.PageMediaSizeCapability?.Any(tamanho => tamanho.PageMediaSizeName == PageMediaSizeName.ISOA4) == true;
        if (temA4)
        {
            ticket.PageMediaSize = new PageMediaSize(PageMediaSizeName.ISOA4);
        }

        var validado = fila.MergeAndValidatePrintTicket(fila.DefaultPrintTicket, ticket);
        var aplicado = validado.ValidatedPrintTicket ?? ticket;
        dialogo.PrintTicket = aplicado;
        fila.UserPrintTicket = aplicado;
        fila.CurrentJobSettings.CurrentPrintTicket = aplicado;
    }

    private static (double Largura, double Altura) AreaDaFolha(PrintDialog dialogo, bool paisagem)
    {
        var area = dialogo.PrintQueue.GetPrintCapabilities(dialogo.PrintTicket).PageImageableArea;
        var largura = area?.ExtentWidth ?? dialogo.PrintableAreaWidth;
        var altura = area?.ExtentHeight ?? dialogo.PrintableAreaHeight;
        if (largura <= 1 || altura <= 1)
        {
            largura = 793;
            altura = 1122;
        }

        if (paisagem && largura < altura)
        {
            (largura, altura) = (altura, largura);
        }

        if (!paisagem && largura > altura)
        {
            (largura, altura) = (altura, largura);
        }

        return (largura, altura);
    }

    private void AoTecla(object sender, KeyEventArgs e)
    {
        if (e.Key == Key.PrintScreen || (e.Key == Key.P && Keyboard.Modifiers == ModifierKeys.Control) || (e.Key == Key.S && Keyboard.Modifiers == ModifierKeys.Control))
        {
            e.Handled = true;
        }
    }
}
