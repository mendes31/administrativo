using System.Printing;
using System.Windows;

namespace Tiaraju.Visualizador;

public partial class CopiaControladaWindow : Window
{
    public int SetorId { get; private set; }
    public string SenhaInformada { get; private set; } = "";
    public string JustificativaTexto { get; private set; } = "";
    public int Quantidade { get; private set; } = 1;
    public string ImpressoraNome { get; private set; } = "";

    public CopiaControladaWindow(SessaoDocumento sessao)
    {
        InitializeComponent();
        Documento.Text = string.IsNullOrWhiteSpace(sessao.Titulo) ? "Documento" : sessao.Titulo;
        Revisao.Text = string.IsNullOrWhiteSpace(sessao.Revisao) ? "—" : "Rev. " + sessao.Revisao;
        Setor.ItemsSource = sessao.Departamentos;
        if (sessao.Departamentos.Count > 0)
        {
            Setor.SelectedIndex = 0;
        }
        try
        {
            ImpressoraNome = LocalPrintServer.GetDefaultPrintQueue().Name;
        }
        catch
        {
            ImpressoraNome = "Impressora padrão";
        }
        Impressora.Text = ImpressoraNome;
    }

    private void Confirmar(object sender, RoutedEventArgs e)
    {
        if (Setor.SelectedItem is not DepartamentoDocumento setor)
        {
            Aviso.Text = "Informe o setor da via.";
            return;
        }
        var texto = Justificativa.Text.Trim();
        if (texto.Length < 5)
        {
            Aviso.Text = "Informe a justificativa da emissão.";
            return;
        }
        if (string.IsNullOrEmpty(Senha.Password))
        {
            Aviso.Text = "Informe a senha de quem está logado.";
            return;
        }

        SetorId = setor.Id;
        JustificativaTexto = texto;
        SenhaInformada = Senha.Password;
        ImpressoraNome = Impressora.Text;
        Quantidade = Qtd5.IsChecked == true ? 5
            : Qtd4.IsChecked == true ? 4
            : Qtd3.IsChecked == true ? 3
            : Qtd2.IsChecked == true ? 2
            : 1;
        DialogResult = true;
    }
}
