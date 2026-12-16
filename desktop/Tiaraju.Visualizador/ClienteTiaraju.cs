using System.IO;
using System.Net.Http;
using System.Net.Http.Headers;
using System.Net.Http.Json;
using System.Text.Json.Serialization;
using System.Windows.Media;
using System.Windows.Media.Imaging;

namespace Tiaraju.Visualizador;

public sealed class SessaoDocumento
{
    [JsonPropertyName("token")]
    public string Token { get; set; } = "";

    [JsonPropertyName("titulo")]
    public string Titulo { get; set; } = "";

    [JsonPropertyName("usuario")]
    public string Usuario { get; set; } = "";

    [JsonPropertyName("paginas")]
    public int Paginas { get; set; }

    [JsonPropertyName("pode_imprimir")]
    public bool PodeImprimir { get; set; }

    [JsonPropertyName("pode_copia_controlada")]
    public bool PodeCopiaControlada { get; set; }

    [JsonPropertyName("uso")]
    public string Uso { get; set; } = "posto";

    [JsonPropertyName("revisao")]
    public string Revisao { get; set; } = "";

    [JsonPropertyName("departamentos")]
    public List<DepartamentoDocumento> Departamentos { get; set; } = new();
}

public sealed class DepartamentoDocumento
{
    [JsonPropertyName("id")]
    public int Id { get; set; }

    [JsonPropertyName("nome")]
    public string Nome { get; set; } = "";
}

public sealed class RespostaImpressao
{
    [JsonPropertyName("permitido")]
    public bool Permitido { get; set; }

    [JsonPropertyName("mensagem")]
    public string Mensagem { get; set; } = "";

    [JsonPropertyName("numero_copia")]
    public string? NumeroCopia { get; set; }

    [JsonPropertyName("registro")]
    public int Registro { get; set; }

    [JsonPropertyName("registros")]
    public List<int> Registros { get; set; } = new();

    [JsonPropertyName("marca")]
    public string Marca { get; set; } = "";
}

public sealed class ClienteTiaraju
{
    private readonly HttpClient _http = new();
    private readonly string _urlBase;
    private string? _token;

    public ClienteTiaraju()
    {
        _urlBase = LerUrlBase().TrimEnd('/');
    }

    public async Task<SessaoDocumento> AbrirAsync(string? codigo, bool demonstracao)
    {
        if (demonstracao)
        {
            _token = "demo";
            return new SessaoDocumento
            {
                Token = "demo",
                Titulo = "Demonstração do visualizador",
                Usuario = "Usuário de demonstração",
                Paginas = 2,
                PodeImprimir = true,
                PodeCopiaControlada = false,
            };
        }

        if (string.IsNullOrWhiteSpace(codigo))
        {
            throw new InvalidOperationException("Abra o documento pelo botão do Tiaraju.");
        }

        using var resposta = await _http.PostAsJsonAsync($"{_urlBase}/visualizador/sessao", new { codigo });
        resposta.EnsureSuccessStatusCode();
        var sessao = await resposta.Content.ReadFromJsonAsync<SessaoDocumento>()
            ?? throw new InvalidOperationException("O Tiaraju não devolveu a sessão.");

        _token = sessao.Token;
        _http.DefaultRequestHeaders.Authorization = new AuthenticationHeaderValue("Bearer", sessao.Token);
        _http.DefaultRequestHeaders.Remove("X-Tiaraju-Token");
        _http.DefaultRequestHeaders.Add("X-Tiaraju-Token", sessao.Token);
        return sessao;
    }

    public async Task<ImageSource> PaginaAsync(int numero)
    {
        if (_token == "demo")
        {
            return PaginaDemo(numero);
        }

        var bytes = await _http.GetByteArrayAsync($"{_urlBase}/visualizador/pagina/{numero}");
        return BitmapDeBytes(bytes);
    }

    public async Task<ImageSource> PaginaImpressaoAsync(int numero, int registro)
    {
        var bytes = await _http.GetByteArrayAsync($"{_urlBase}/visualizador/pagina/{numero}?registro={registro}");
        return BitmapDeBytes(bytes);
    }

    public async Task<ImageSource> FolhaImpressaAsync(int registro)
    {
        var bytes = await _http.GetByteArrayAsync($"{_urlBase}/visualizador/folha/{registro}");
        return BitmapDeBytes(bytes);
    }

    public async Task<RespostaImpressao> PedirImpressaoAsync(string tipo, int setorId = 0, string motivo = "", string senha = "", int quantidade = 1, string justificativa = "", string impressora = "")
    {
        if (_token == "demo")
        {
            return new RespostaImpressao
            {
                Permitido = true,
                Marca = "CÓPIA NÃO CONTROLADA — demonstração",
                Mensagem = "Demonstração. Nenhuma via foi numerada.",
            };
        }

        var resposta = await _http.PostAsJsonAsync($"{_urlBase}/visualizador/impressao", new Dictionary<string, object?>
        {
            ["tipo"] = tipo,
            ["setor_id"] = setorId,
            ["motivo"] = motivo,
            ["senha"] = senha,
            ["quantidade"] = quantidade,
            ["justificativa"] = justificativa,
            ["impressora"] = impressora,
        });
        resposta.EnsureSuccessStatusCode();
        return await resposta.Content.ReadFromJsonAsync<RespostaImpressao>()
            ?? new RespostaImpressao { Mensagem = "Resposta vazia do servidor." };
    }

    private static ImageSource PaginaDemo(int numero)
    {
        var desenho = new DrawingVisual();
        using (var contexto = desenho.RenderOpen())
        {
            contexto.DrawRectangle(Brushes.White, null, new System.Windows.Rect(0, 0, 900, 1200));
            contexto.DrawText(
                new FormattedText(
                    $"Página {numero} de demonstração\nCÓPIA NÃO CONTROLADA\nUsuário de demonstração",
                    System.Globalization.CultureInfo.GetCultureInfo("pt-BR"),
                    System.Windows.FlowDirection.LeftToRight,
                    new Typeface("Segoe UI"),
                    28,
                    Brushes.IndianRed,
                    1),
                new System.Windows.Point(40, 80));
        }

        var bitmap = new RenderTargetBitmap(900, 1200, 96, 96, PixelFormats.Pbgra32);
        bitmap.Render(desenho);
        bitmap.Freeze();
        return bitmap;
    }

    private static ImageSource BitmapDeBytes(byte[] bytes)
    {
        var imagem = new BitmapImage();
        using var fluxo = new MemoryStream(bytes);
        imagem.BeginInit();
        imagem.CacheOption = BitmapCacheOption.OnLoad;
        imagem.StreamSource = fluxo;
        imagem.EndInit();
        imagem.Freeze();
        return imagem;
    }

    private static string LerUrlBase()
    {
        var caminho = Path.Combine(AppContext.BaseDirectory, "appsettings.json");
        if (!File.Exists(caminho))
        {
            return "http://localhost/administrativo";
        }

        var texto = File.ReadAllText(caminho);
        var inicio = texto.IndexOf("http", StringComparison.OrdinalIgnoreCase);
        if (inicio < 0)
        {
            return "http://localhost/administrativo";
        }

        var fim = texto.IndexOf('"', inicio);
        return fim > inicio ? texto[inicio..fim] : texto[inicio..];
    }
}
